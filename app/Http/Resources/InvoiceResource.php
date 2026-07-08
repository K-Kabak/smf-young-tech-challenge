<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'issued_at' => $this->issued_at?->toDateString(),
            'status' => $this->status,
            'file_path' => $this->file_path,
            'original_filename' => $this->original_filename,
            'mime_type' => $this->mime_type,
            'ocr_text' => $this->ocr_text,
            'extracted_data' => $this->extracted_data,
            'error_message' => $this->error_message,
            'contractor' => $this->whenLoaded('contractor', fn () => [
                'id' => $this->contractor?->id,
                'name' => $this->contractor?->name,
                'nip' => $this->contractor?->nip,
                'address' => $this->contractor?->address,
            ]),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'id' => $item->id,
                'name' => $item->name,
                'quantity' => (float) $item->quantity,
                'unit_price' => $item->unit_price === null ? null : (float) $item->unit_price,
                'total' => $item->total === null ? null : (float) $item->total,
                'currency' => $item->currency,
            ])->values()),
            'payment' => $this->whenLoaded('payment', fn () => $this->payment ? [
                'id' => $this->payment->id,
                'amount' => $this->payment->amount === null ? null : (float) $this->payment->amount,
                'currency' => $this->payment->currency,
                'method' => $this->payment->method,
                'paid_at' => $this->payment->paid_at?->toDateString(),
            ] : null),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
