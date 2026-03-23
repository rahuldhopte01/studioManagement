<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\SubscriptionTransaction;
use Illuminate\Http\RedirectResponse;

class PlatformBillingController extends Controller
{
    public function transactions()
    {
        $transactions = SubscriptionTransaction::query()
            ->with(['tenant', 'plan', 'topUpProduct'])
            ->latest()
            ->paginate(20);

        return view('platform.billing.transactions', compact('transactions'));
    }

    public function invoices()
    {
        $invoices = Invoice::query()
            ->with(['tenant', 'items.plan', 'items.topUpProduct', 'transaction'])
            ->latest('issued_at')
            ->latest()
            ->paginate(20);

        return view('platform.billing.invoices', compact('invoices'));
    }

    public function failedPayments()
    {
        $transactions = SubscriptionTransaction::query()
            ->with(['tenant', 'plan', 'topUpProduct'])
            ->where('status', 'failed')
            ->latest()
            ->paginate(20);

        return view('platform.billing.failed-payments', compact('transactions'));
    }

    public function markInvoicePaid(Invoice $invoice): RedirectResponse
    {
        if ($invoice->status !== 'paid') {
            $invoice->status = 'paid';
            $invoice->paid_at = now();
            $invoice->save();

            if ($invoice->transaction && $invoice->transaction->status !== 'paid') {
                $invoice->transaction->status = 'paid';
                $invoice->transaction->paid_at = now();
                $invoice->transaction->save();
            }
        }

        return redirect()->route('platform.billing.invoices')->with('success', __('Invoice marked as paid.'));
    }
}
