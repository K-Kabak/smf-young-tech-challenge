<?php

namespace App\Services;

use App\Models\Contractor;
use App\Models\Invoice;
use Illuminate\Support\Facades\DB;

class InvoicePersister
{
    public function fromExtraction(array $extraction, array $attributes = []): Invoice
    {
        return DB::transaction(function () use ($extraction, $attributes): Invoice {
            $contractorData = $extraction['contractor'] ?? [];
            $contractor = Contractor::create([
                'name' => $contractorData['name'] ?? 'Nieznany kontrahent',
                'nip' => $contractorData['nip'] ?? null,
                'address' => $contractorData['address'] ?? null,
            ]);

            $invoice = Invoice::create(array_merge([
                'contractor_id' => $contractor->id,
                'number' => $extraction['invoice']['number'] ?? null,
                'issued_at' => $extraction['invoice']['issued_at'] ?? null,
                'status' => Invoice::STATUS_PROCESSED,
                'extracted_data' => $extraction,
            ], $attributes));

            foreach (($extraction['items'] ?? []) as $item) {
                $invoice->items()->create([
                    'name' => $item['name'] ?? 'Pozycja',
                    'quantity' => $item['quantity'] ?? 1,
                    'unit_price' => $item['unit_price'] ?? null,
                    'total' => $item['total'] ?? null,
                    'currency' => $item['currency'] ?? ($extraction['payment']['currency'] ?? 'PLN'),
                ]);
            }

            $payment = $extraction['payment'] ?? [];
            $invoice->payment()->create([
                'amount' => $payment['amount'] ?? null,
                'currency' => $payment['currency'] ?? 'PLN',
                'method' => $payment['method'] ?? null,
                'paid_at' => $payment['paid_at'] ?? null,
            ]);

            return $invoice->load(['contractor', 'items', 'payment']);
        });
    }
}
