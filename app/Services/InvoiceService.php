<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    public function nextNumber(): string
    {
        $prefix = 'INV-' . now()->format('Ymd');
        $lastNumber = Invoice::query()
            ->where('number', 'like', $prefix . '-%')
            ->orderByDesc('id')
            ->value('number');

        $sequence = 1;
        if ($lastNumber && preg_match('/-(\d+)$/', $lastNumber, $matches)) {
            $sequence = ((int) $matches[1]) + 1;
        }

        return sprintf('%s-%04d', $prefix, $sequence);
    }

    public function createDraft(
        Tenant $tenant,
        array $lineItems,
        ?User $actor = null,
        ?TenantSubscription $subscription = null,
        array $attributes = []
    ): Invoice {
        return DB::transaction(function () use ($tenant, $lineItems, $actor, $subscription, $attributes) {
            $subtotal = collect($lineItems)->sum(fn ($item) => (float) $item['line_total']);
            $taxAmount = (float) ($attributes['tax_amount'] ?? 0);
            $currency = strtoupper((string) ($attributes['currency'] ?? 'EUR'));

            $invoice = Invoice::create([
                'tenant_id' => $tenant->id,
                'tenant_subscription_id' => $subscription?->id,
                'number' => $this->nextNumber(),
                'status' => $attributes['status'] ?? 'draft',
                'currency' => $currency,
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'total_amount' => $subtotal + $taxAmount,
                'issued_at' => $attributes['issued_at'] ?? now(),
                'due_at' => $attributes['due_at'] ?? now()->addDays(7),
                'created_by_user_id' => $actor?->id,
                'notes' => $attributes['notes'] ?? null,
                'meta' => $attributes['meta'] ?? null,
            ]);

            foreach ($lineItems as $item) {
                $invoice->items()->create([
                    'plan_id' => $item['plan_id'] ?? null,
                    'top_up_product_id' => $item['top_up_product_id'] ?? null,
                    'item_type' => $item['item_type'],
                    'description' => $item['description'],
                    'quantity' => (int) ($item['quantity'] ?? 1),
                    'unit_amount' => $item['unit_amount'],
                    'line_total' => $item['line_total'],
                    'meta' => $item['meta'] ?? null,
                ]);
            }

            return $invoice->fresh('items');
        });
    }

    public function markPaid(Invoice $invoice, $paidAt = null, $transactionId = null): Invoice
    {
        $invoice->status = 'paid';
        $invoice->paid_at = $paidAt ?: now();
        $invoice->subscription_transaction_id = $transactionId ?: $invoice->subscription_transaction_id;
        $invoice->save();

        return $invoice->fresh('items');
    }

    public function markVoided(Invoice $invoice, ?string $note = null): Invoice
    {
        $meta = (array) $invoice->meta;
        if ($note) {
            $meta['void_note'] = $note;
        }

        $invoice->status = 'void';
        $invoice->voided_at = now();
        $invoice->meta = $meta;
        $invoice->save();

        return $invoice->fresh('items');
    }
}
