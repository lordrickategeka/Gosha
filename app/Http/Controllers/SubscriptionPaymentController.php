<?php

namespace App\Http\Controllers;

use App\Domains\Finance\Services\BillingService;
use App\Domains\Platform\Models\VendorPlatformInvoice;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubscriptionPaymentController extends Controller
{
    public function pay(Request $request, VendorPlatformInvoice $invoice)
    {
        abort_unless($invoice->vendor_id === $request->user()->vendor_id, 403);
        abort_unless(app(\App\Domains\Platform\Services\SelfServiceSubscriptionService::class)->isOwner($request->user()), 403);

        // All subscription payments must go through ComHub. ComHub owns the
        // Flutterwave account and credentials; GarageHQ must never fall back
        // to a direct Flutterwave integration for this flow.
        try {
            return redirect()->away(app(\App\Domains\Platform\Services\CreamThemePaymentService::class)->checkout($invoice, $request->user()));
        } catch (\RuntimeException $exception) {
            return redirect()->route('billing.subscription')->with('error', $exception->getMessage());
        } catch (\Throwable) {
            return redirect()->route('billing.subscription')->with('error', 'Checkout is temporarily unavailable. Please try again shortly.');
        }
    }

    public function callback(Request $request)
    {
        $txRef = (string) $request->query('tx_ref');
        $attempt = \App\Domains\Platform\Models\SubscriptionPaymentAttempt::where('tx_ref', $txRef)->first();
        if ($attempt) {
            abort_unless($attempt->invoice->vendor_id === $request->user()->vendor_id && app(\App\Domains\Platform\Services\SelfServiceSubscriptionService::class)->isOwner($request->user()), 403);
            try {
                $confirmed = app(\App\Domains\Platform\Services\CreamThemePaymentService::class)->reconcile($attempt);
            } catch (\Throwable) {
                $confirmed = false;
            }

            return redirect()->route('billing.subscription')->with($confirmed ? 'success' : 'error', $confirmed
                ? 'Payment confirmed. Your subscription is active.'
                : 'Payment is not confirmed yet. You can retry checkout if cancelled; pending payments are checked automatically.');
        }
        $transactionId = (string) $request->query('transaction_id');
        $status = (string) $request->query('status');

        if ($txRef === '' || $transactionId === '' || $status !== 'successful') {
            return redirect()->route('billing.subscription')->with('error', 'Payment was not completed.');
        }

        $result = app(BillingService::class)->reconcileFlutterwaveTransaction($txRef, $transactionId);

        if ($result['success'] ?? false) {
            return redirect()->route('billing.subscription')->with('success', 'Payment confirmed — your subscription is active.');
        }

        return redirect()->route('billing.subscription')->with(
            'error',
            $result['message'] ?? 'We could not confirm your payment yet. It may take a moment — please check back shortly.'
        );
    }

    /**
     * Minimal data export offered while a vendor's account is locked, so
     * they aren't cut off from their own customer list while sorting out
     * payment. Gated by the billing_lockdown_export_enabled platform setting.
     */
    public function exportData(Request $request): StreamedResponse
    {
        $vendor = $request->user()->vendor;
        abort_unless($vendor, 403);

        $filename = 'customers-export-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($vendor) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Name', 'Phone', 'Email', 'Address', 'Customer Since']);

            $vendor->customers()->orderBy('name')->chunk(200, function ($customers) use ($handle) {
                foreach ($customers as $customer) {
                    fputcsv($handle, [
                        $customer->name,
                        $customer->phone,
                        $customer->email,
                        $customer->address,
                        $customer->created_at?->format('Y-m-d'),
                    ]);
                }
            });

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
