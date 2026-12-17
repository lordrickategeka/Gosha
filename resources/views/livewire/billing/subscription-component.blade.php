<div class="max-w-4xl mx-auto p-6 space-y-6">
    <x-garage-setup />
    <h1 class="text-2xl font-bold">My Subscription</h1>
    @if($awaitingApproval)
        <div class="alert alert-info">Your supplier business is awaiting approval. Your trial clock and paid billing have not started.</div>
    @elseif($restricted && $subscription?->status === 'paused')
        <div class="alert alert-warning" role="alert"><span>Payment is required to activate your selected subscription. Your garage data is safe. Complete payment to restore access.</span></div>
    @elseif($restricted)
        <div class="alert alert-warning" role="alert"><span>Your trial or subscription has ended. Your garage data is safe. Choose a paid plan and complete payment to restore access.</span></div>
    @endif
    @error('plan')<div class="alert alert-error" role="alert">{{ $message }}</div>@enderror
    @if(!$isBillingOwner)<p class="text-sm text-base-content/60">Ask your business administrator to choose a plan or complete payment.</p>@endif
    @if($isSupplier)<p class="text-sm"><a href="{{ route('supplier.dashboard') }}" class="link link-primary">Supplier dashboard</a> · Existing orders remain accessible after expiry.</p>@endif

    @if($subscription)
        <div class="card bg-base-100 shadow">
            <div class="card-body">
                <div class="flex items-start justify-between flex-wrap gap-2">
                    <div>
                        <h2 class="card-title">{{ $subscription->plan->name }}</h2>
                        <p class="text-base-content/60">{{ $subscription->plan->is_trial ? 'UGX 0 for '.$subscription->plan->trial_days.' days · No card required' : $subscription->plan->getFormattedPriceAttribute() }}</p>
                    </div>
                    <span class="badge {{ match($subscription->status) {
                        'active' => 'badge-success',
                        'trial' => 'badge-info',
                        'past_due' => 'badge-warning',
                        default => 'badge-ghost',
                    } }}">
                        {{ ucfirst(str_replace('_', ' ', $subscription->status)) }}
                    </span>
                </div>

                @if($subscription->isTrialing())
                    <p class="text-sm mt-2">Trial ends {{ $subscription->trial_ends_at->format('d M Y') }}
                        ({{ now()->diffInDays($subscription->trial_ends_at) }} days left).</p>
                @elseif($subscription->isInGracePeriod())
                    <div class="alert alert-warning mt-3">
                        <span>Payment overdue. You have {{ $subscription->graceDaysRemaining() }} day(s) left before your account is restricted.</span>
                    </div>
                @elseif($subscription->isLocked())
                    <div class="alert alert-error mt-3">
                        <span>Your account is currently restricted. Pay the outstanding invoice below to restore access.</span>
                    </div>
                @elseif($subscription->current_period_end)
                    <p class="text-sm mt-2">Current period ends {{ $subscription->current_period_end->format('d M Y') }}.</p>
                @endif

                @if(!$subscription->self_service)
                <div class="form-control mt-4">
                    <label class="label cursor-pointer justify-start gap-3 w-fit">
                        <input type="checkbox" class="toggle toggle-primary" wire:click="toggleAutoRenew" @checked($subscription->auto_renew) />
                        <span class="label-text">Auto-renew subscription</span>
                    </label>
                </div>
                @else
                    <p class="text-sm mt-3 text-base-content/60">No automatic charge. Renew manually using secure Flutterwave checkout.</p>
                @endif

                <div class="mt-4">
                    <button wire:click="togglePlans" class="btn btn-ghost btn-sm">
                        {{ $showPlans ? 'Hide plans' : 'Change plan' }}
                    </button>
                </div>

                @if($showPlans || $restricted)
                    <div class="grid gap-3 sm:grid-cols-2 mt-3">
                        @foreach($plans as $plan)
                            <div class="card border-2 {{ $subscription->pricing_plan_id === $plan->id ? 'border-primary' : 'border-base-300' }}">
                                <div class="card-body p-4">
                                    <h3 class="font-semibold">{{ $plan->name }}</h3>
                                    @include('livewire.auth.partials.plan-costs', ['plan' => $plan])
                                    @if($subscription->pricing_plan_id === $plan->id && in_array($subscription->status, ['active', 'trial'], true) && !$restricted)
                                        <span class="badge badge-success badge-sm w-fit">Active plan</span>
                                    @elseif($subscription->pricing_plan_id === $plan->id && $restricted)
                                        <span class="badge badge-warning badge-sm w-fit">Payment required</span>
                                    @else
                                        <span class="badge badge-ghost badge-sm w-fit">Available plan</span>
                                    @endif
                                    @if($isBillingOwner && !$awaitingApproval)
                                        <button wire:click="changePlan({{ $plan->id }})" wire:loading.attr="disabled" class="btn btn-sm btn-outline btn-primary mt-1">
                                            {{ $subscription->pricing_plan_id === $plan->id && $restricted ? 'Pay now' : ($subscription->pricing_plan_id === $plan->id ? 'Renew this plan' : 'Choose this plan') }}
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @else
        <div class="alert alert-info">You don't have an active subscription. Choose a plan to get started.</div>
        <div class="grid gap-3 sm:grid-cols-2">
            @foreach($plans as $plan)
                <div class="card border-2 border-base-300">
                    <div class="card-body p-4">
                        <h3 class="font-semibold">{{ $plan->name }}</h3>
                        <p class="font-bold">{{ $plan->getFormattedPriceAttribute() }}</p>
                        @include('livewire.auth.partials.plan-costs', ['plan' => $plan])
                        @if($isBillingOwner)<button wire:click="changePlan({{ $plan->id }})" wire:loading.attr="disabled" class="btn btn-sm btn-primary mt-1">Choose</button>@endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="card bg-base-100 shadow">
        <div class="card-body">
            <h2 class="card-title mb-2">Invoices</h2>
            @if($invoices->isEmpty())
                <p class="text-base-content/60 text-sm">No invoices yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Invoice</th>
                                <th>Issued</th>
                                <th>Due / coverage ends</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($invoices as $invoice)
                                <tr>
                                    <td>{{ $invoice->invoice_number }}</td>
                                    <td>{{ $invoice->issue_date?->format('d M Y') }}</td>
                                    <td>{{ ($invoice->period_end ?? $invoice->due_date)?->format('d M Y') }}</td>
                                    <td>{{ $invoice->currency }} {{ number_format($invoice->total, 2) }}</td>
                                    <td>
                                        <span class="badge badge-sm {{ match($invoice->status) {
                                            'paid' => 'badge-success',
                                            'overdue' => 'badge-error',
                                            'partially_paid' => 'badge-warning',
                                            default => 'badge-ghost',
                                        } }}">{{ ucfirst(str_replace('_', ' ', $invoice->status)) }}</span>
                                    </td>
                                    <td>
                                        @if(in_array($invoice->status, ['pending', 'partially_paid', 'overdue']) && $isBillingOwner && !$awaitingApproval)
                                            <form method="POST" action="{{ route('billing.pay', $invoice) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-xs btn-primary">Pay Now</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
