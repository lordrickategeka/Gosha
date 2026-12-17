<?php

namespace App\Domains\Platform\Services;

use App\Domains\Platform\Models\PlatformSetting;
use App\Domains\Platform\Models\PricingPlan;
use App\Domains\Platform\Models\SubscriptionNotice;
use App\Domains\Platform\Models\Vendor;
use App\Domains\Platform\Models\VendorPlatformInvoice;
use App\Domains\Platform\Models\VendorSubscription;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SelfServiceSubscriptionService
{
    private function trialDays(PricingPlan $plan): int
    {
        return max(1, (int) $plan->trial_days);
    }

    public function audience(?Vendor $vendor): string
    {
        return $vendor?->vendor_type === 'supplier' ? 'supplier' : 'garage';
    }

    public function isOwner(\App\Models\User $user): bool
    {
        return $this->audience($user->vendor) === 'supplier' ? $user->hasRole('supplier_admin') : $user->hasRole('vendor-owner');
    }

    public function current(?Vendor $vendor): ?VendorSubscription
    {
        if (! $vendor) {
            return null;
        }

        $subscriptions = $vendor->subscriptions()->with('plan')->latest('id')->get();

        // A newer pending/paused quote must not hide the plan that currently
        // gives the business access (for example, an active trial).
        return $subscriptions->first(fn (VendorSubscription $subscription) =>
            in_array($subscription->status, ['active', 'trial'], true)
            && ! $this->restricted($subscription)
        )
            ?? $subscriptions->first(fn (VendorSubscription $subscription) =>
                $subscription->status === 'past_due' && ! $this->restricted($subscription)
            )
            ?? $subscriptions->first();
    }

    public function available(PricingPlan $plan): bool
    {
        return $plan->is_active && ($plan->is_trial || ($plan->hasSubscriptionComponent() && $plan->base_price > 0));
    }

    public function start(Vendor $vendor, PricingPlan $plan): VendorSubscription
    {
        if (! $this->available($plan) || $plan->audience !== $this->audience($vendor)) {
            throw ValidationException::withMessages(['selectedPlanId' => 'Choose a trial or a paid subscription plan.']);
        }
        if ($plan->is_trial && $vendor->subscriptions()->exists()) {
            throw ValidationException::withMessages(['selectedPlanId' => 'The free trial is available only once per business.']);
        }
        $existing = $vendor->subscriptions()->where('self_service', true)->latest('id')->first();
        if ($existing) {
            if ($plan->is_trial) {
                throw ValidationException::withMessages(['selectedPlanId' => 'The free trial is available only once per business.']);
            }

            // Reuse the existing subscription when signup or a repeated
            // selection is submitted. This prevents duplicate subscriptions
            // and lets purchaseInvoice deduplicate the pending quote too.
            $this->purchaseInvoice($existing, $plan);

            return $existing;
        }
        $awaitingApproval = $vendor->vendor_type === 'supplier' && ! $vendor->is_verified_supplier;
        $trialing = $plan->is_trial && ! $awaitingApproval;
        $trialEnd = $trialing ? now()->addDays($this->trialDays($plan)) : null;
        $subscription = VendorSubscription::create([
            'vendor_id' => $vendor->id, 'pricing_plan_id' => $plan->id, 'self_service' => true,
            'status' => $trialing ? 'trial' : 'paused', 'auto_renew' => false,
            'trial_ends_at' => $trialEnd,
            'current_period_start' => $trialing ? now() : null,
            'current_period_end' => $trialEnd,
        ]);
        $vendor->update(['pricing_plan_id' => $plan->id, 'trial_ends_at' => $subscription->trial_ends_at]);
        if (! $plan->is_trial && ! $awaitingApproval) {
            $this->purchaseInvoice($subscription, $plan);
        }
        if ($vendor->vendor_type === 'supplier' && $plan->is_trial && ! $awaitingApproval) {
            $this->notice($subscription, 'trial-started', 'Your supplier trial has started',
                'Your free supplier trial ends on '.$subscription->trial_ends_at->format('d M Y H:i T').'. Marketplace commission is waived during the trial. No card or automatic charge.');
        }

        return $subscription;
    }

    public function approveSupplier(Vendor $vendor): void
    {
        if ($vendor->vendor_type !== 'supplier' || ! $vendor->is_verified_supplier) {
            return;
        }
        DB::transaction(function () use ($vendor) {
            Vendor::whereKey($vendor->id)->lockForUpdate()->firstOrFail();
            $subscription = $this->current($vendor);
            if (! $subscription?->self_service || $subscription->status !== 'paused' || $subscription->last_payment_at || $subscription->trial_ends_at) {
                return;
            }
            if ($subscription->plan->is_trial) {
                $end = now()->addDays($this->trialDays($subscription->plan));
                $subscription->update(['status' => 'trial', 'current_period_start' => now(), 'current_period_end' => $end, 'trial_ends_at' => $end]);
                $vendor->update(['trial_ends_at' => $end]);
                $this->notice($subscription, 'trial-started', 'Your supplier trial has started',
                    'Your supplier business is approved. Your free trial ends on '.$end->format('d M Y H:i T').'. Subscription fees and marketplace commission are waived during the trial. No card or automatic charge.');
            } else {
                $this->purchaseInvoice($subscription, $subscription->plan);
                $this->notice($subscription, 'supplier-approved', 'Your supplier business is approved', 'Your subscription invoice is ready in Billing. Complete payment to activate selling.');
            }
        });
    }

    public function purchaseInvoice(VendorSubscription $subscription, PricingPlan $plan): VendorPlatformInvoice
    {
        if ($plan->is_trial || ! $this->available($plan) || $plan->audience !== $this->audience($subscription->vendor)) {
            throw ValidationException::withMessages(['plan' => 'Choose an available paid subscription. Trials cannot be restarted.']);
        }
        if ($subscription->vendor->vendor_type === 'supplier' && ! $subscription->vendor->is_verified_supplier) {
            throw ValidationException::withMessages(['plan' => 'Your supplier business must be approved before payment.']);
        }

        return DB::transaction(function () use ($subscription, $plan) {
            $vendor = Vendor::whereKey($subscription->vendor_id)->lockForUpdate()->firstOrFail();
            if ($vendor->vendor_type === 'supplier') {
                app(\App\Domains\Marketplace\Services\SupplierPlanAccess::class)->assertPlanFits($vendor, $plan);
            }
            VendorSubscription::whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            // One unpaid quote at a time for the whole business. This also
            // repairs duplicates created on older subscription rows by moving
            // the reusable quote onto the current subscription.
            $existing = VendorPlatformInvoice::where('vendor_id', $subscription->vendor_id)
                ->where('type', VendorPlatformInvoice::TYPE_SUBSCRIPTION)
                ->unpaid()
                ->lockForUpdate()
                ->get()
                ->first(fn (VendorPlatformInvoice $invoice) => isset($invoice->metadata['target_plan_id']));
            if ($existing) {
                if ((int) $existing->metadata['target_plan_id'] !== $plan->id) {
                    throw ValidationException::withMessages(['plan' => 'An invoice is already awaiting payment. Complete it before choosing another plan.']);
                }

                if ($existing->vendor_subscription_id !== $subscription->id) {
                    $existing->update(['vendor_subscription_id' => $subscription->id]);
                }

                return $existing;
            }
            $price = (float) $plan->base_price;
            $prorationCredit = 0.0;
            $proratedPlanAmount = $price;
            $upgradeFromPlanId = null;
            $upgradePeriodEnd = null;

            // A paid upgrade takes effect immediately, but only charges for
            // the remaining portion of the current billing period. The old
            // plan's unused value is credited against the new plan's value.
            $lockedSubscription = VendorSubscription::with('plan')->find($subscription->id);
            if ($lockedSubscription?->status === VendorSubscription::STATUS_ACTIVE
                && $lockedSubscription->current_period_end?->isFuture()
                && (int) $lockedSubscription->pricing_plan_id !== (int) $plan->id
                && $lockedSubscription->plan
                && $price > (float) $lockedSubscription->plan->base_price) {
                $remainingDays = max(0.0, now()->floatDiffInDays($lockedSubscription->current_period_end));
                $oldCycleDays = max(1, $lockedSubscription->plan->getBillingCycleDays());
                $newCycleDays = max(1, $plan->getBillingCycleDays());
                $prorationCredit = round((float) $lockedSubscription->plan->base_price * ($remainingDays / $oldCycleDays), 2);
                $proratedPlanAmount = round($price * ($remainingDays / $newCycleDays), 2);
                $upgradeFromPlanId = $lockedSubscription->pricing_plan_id;
                $upgradePeriodEnd = $lockedSubscription->current_period_end->toIso8601String();
            }

            // Setup fees apply only on the first paid activation, not on every renewal.
            $setup = $subscription->last_payment_at ? 0 : (float) $plan->setup_fee;
            $taxableAmount = max(0, $proratedPlanAmount - $prorationCredit);
            $tax = round($taxableAmount * (float) PlatformSetting::get(PlatformSetting::PLATFORM_TAX_RATE, 0) / 100, 2);
            $invoice = VendorPlatformInvoice::create([
                'invoice_number' => 'GHQ-'.now()->format('Ymd').'-'.Str::upper(Str::random(10)),
                'vendor_id' => $subscription->vendor_id, 'vendor_subscription_id' => $subscription->id,
                'type' => 'subscription', 'status' => 'pending', 'currency' => strtoupper($plan->currency),
                'issue_date' => now(), 'due_date' => now(), 'tax_amount' => $tax,
                'metadata' => ['target_plan_id' => $plan->id, 'billing_cycle_days' => $plan->getBillingCycleDays(),
                    'plan_name' => $plan->name, 'self_service' => true,
                    'proration_credit' => $prorationCredit, 'prorated_plan_amount' => $proratedPlanAmount,
                    'upgrade_from_plan_id' => $upgradeFromPlanId, 'upgrade_period_end' => $upgradePeriodEnd],
            ]);
            $invoice->addItem(
                $upgradeFromPlanId
                    ? $plan->name.' upgrade - remaining billing period'
                    : $plan->name.' subscription - '.$plan->getBillingCycleLabel(),
                $proratedPlanAmount,
                'subscription'
            );
            if ($prorationCredit > 0) {
                $invoice->discount_amount = $prorationCredit;
            }
            if ($setup > 0) {
                $invoice->addItem('Setup fee', $setup, 'setup_fee');
            }
            $invoice->calculateTotals();

            return $invoice;
        });
    }

    public function activatePaidInvoice(VendorPlatformInvoice $invoice): void
    {
        if ($invoice->type === 'commission' && ! empty($invoice->metadata['marketplace_transaction_id'])) {
            \App\Domains\Marketplace\Models\MarketplaceTransaction::whereKey($invoice->metadata['marketplace_transaction_id'])->update(['status' => 'settled']);
            if ($invoice->subscription) {
                $this->notice($invoice->subscription, 'commission-paid-'.$invoice->id, 'Marketplace commission payment confirmed', 'Your marketplace commission invoice '.$invoice->invoice_number.' has been paid. This payment does not change your subscription period.');
            }

            return;
        }
        $subscription = VendorSubscription::whereKey($invoice->vendor_subscription_id)->lockForUpdate()->firstOrFail();
        $metadata = $invoice->metadata ?? [];
        if (empty($metadata['self_service']) || empty($metadata['target_plan_id'])) {
            $subscription->reactivate();

            return;
        }
        $start = now();
        $upgrade = ! empty($metadata['upgrade_from_plan_id'])
            && $subscription->status === VendorSubscription::STATUS_ACTIVE
            && $subscription->current_period_end?->isFuture();
        // Prepayment preserves remaining trial time or paid time on the same plan.
        if ($upgrade) {
            // The new plan is active immediately and runs through the end of
            // the period already paid for on the previous plan.
            $end = $subscription->current_period_end->copy();
        } elseif ($subscription->trial_ends_at?->isFuture() && $subscription->status === 'trial') {
            $start = $subscription->trial_ends_at->copy();
            $end = $start->copy()->addDays((int) $metadata['billing_cycle_days']);
        } elseif ($subscription->status === 'active' && $subscription->pricing_plan_id === (int) $metadata['target_plan_id'] && $subscription->current_period_end?->isFuture()) {
            $start = $subscription->current_period_end->copy();
            $end = $start->copy()->addDays((int) $metadata['billing_cycle_days']);
        } else {
            $end = $start->copy()->addDays((int) $metadata['billing_cycle_days']);
        }
        $subscription->update([
            'self_service' => true,
            'pricing_plan_id' => $metadata['target_plan_id'], 'status' => 'active',
            'current_period_start' => now(), 'current_period_end' => $end,
            'next_billing_date' => $end, 'last_payment_at' => now(),
            'grace_ends_at' => null, 'locked_at' => null, 'auto_renew' => false,
        ]);
        $subscription->vendor->update(['pricing_plan_id' => $metadata['target_plan_id'], 'status' => 'active']);
        $invoice->update(['period_start' => $start, 'period_end' => $end, 'due_date' => $end]);
        $this->notice($subscription, 'payment-'.$invoice->id, 'Payment confirmed',
            'Your payment for '.$metadata['plan_name'].' is confirmed. Your access is paid through '.$end->format('d M Y H:i T').'. No automatic charge is enabled.');
    }

    public function restricted(VendorSubscription $subscription): bool
    {
        if (! $subscription->self_service) {
            return false;
        }

        return match ($subscription->status) {
            'trial' => ! $subscription->trial_ends_at || $subscription->trial_ends_at->lessThanOrEqualTo(now()),
            'active' => ! $subscription->current_period_end || $subscription->current_period_end->lessThanOrEqualTo(now()),
            default => true,
        };
    }

    public function tick(): void
    {
        VendorSubscription::where('self_service', true)->where('status', 'paused')->whereNull('trial_ends_at')->whereNull('last_payment_at')
            ->whereHas('vendor', fn ($query) => $query->where('vendor_type', 'supplier')->where('is_verified_supplier', true))
            ->each(fn ($subscription) => $this->approveSupplier($subscription->vendor));
        VendorSubscription::where('self_service', true)->whereIn('status', ['trial', 'active'])->chunkById(100, function ($subscriptions) {
            foreach ($subscriptions as $subscription) {
                DB::transaction(function () use ($subscription) {
                    $subscription = VendorSubscription::whereKey($subscription->id)->lockForUpdate()->firstOrFail();
                    if ($this->restricted($subscription)) {
                        $trial = $subscription->status === 'trial';
                        $subscription->update(['status' => 'expired']);
                        $this->notice($subscription, ($trial ? 'trial-expired' : 'period-expired').'-'.$subscription->current_period_end?->timestamp,
                            $trial ? 'Your GarageHQ trial has ended' : 'Your subscription needs renewal',
                            'Your data is safe. Choose and pay for a subscription from Billing to restore access. Suppliers can still fulfil existing orders.');
                    } elseif ($subscription->status === 'trial') {
                        $hours = now()->diffInHours($subscription->trial_ends_at, false);
                        foreach ([3, 1] as $days) {
                            // Do not send a late three-day reminder alongside the one-day reminder.
                            if ($hours <= $days * 24 && ($days === 1 || $hours > 24)) {
                                $this->notice($subscription, 'trial-reminder-'.$days, 'Your GarageHQ trial ends soon',
                                    'Your free trial ends on '.$subscription->trial_ends_at->format('d M Y H:i T').'. Choose a paid plan in Billing to continue. No card or automatic charge is enabled.');
                            }
                        }
                    }
                });
            }
        });
    }

    public function notice(VendorSubscription $subscription, string $event, string $subject, string $message): void
    {
        foreach ($subscription->vendor->users()->whereHas('roles', fn ($query) => $query->where('name', $subscription->vendor->vendor_type === 'supplier' ? 'supplier_admin' : 'vendor-owner'))->get() as $owner) {
            $notice = SubscriptionNotice::firstOrCreate(['dedupe_key' => $subscription->id.':'.$owner->id.':'.$event], [
                'vendor_subscription_id' => $subscription->id, 'user_id' => $owner->id,
                'event' => $event, 'subject' => $subject, 'message' => $message, 'available_at' => now(),
            ]);
            if ($notice->wasRecentlyCreated) {
                $owner->notify(new \App\Domains\Platform\Notifications\SubscriptionLifecycleNotice($notice));
                // Delivery is driven by the durable outbox, independently of signup success.
            }
        }
    }
}
