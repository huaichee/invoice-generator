<?php

namespace App\Http\Resources;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Invoice
 */
class InvoiceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'issue_date' => $this->issue_date->toDateString(),
            'due_date' => $this->due_date?->toDateString(),
            'currency' => $this->currency,
            'from_name' => $this->from_name,
            'from_details' => $this->from_details,
            'bill_to_name' => $this->bill_to_name,
            'bill_to_details' => $this->bill_to_details,
            'tax_rate' => $this->tax_rate,
            'notes' => $this->notes,
            'items' => $this->whenLoaded('items', fn (): array => $this->items->map(fn (InvoiceItem $item): array => [
                'id' => $item->id,
                'description' => $item->description,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'line_total_cents' => $item->lineTotalInCents(),
            ])->all()),
            'subtotal_cents' => $this->whenLoaded('items', fn (): int => $this->subtotalInCents()),
            'tax_cents' => $this->whenLoaded('items', fn (): int => $this->taxInCents()),
            'total_cents' => $this->whenLoaded('items', fn (): int => $this->totalInCents()),
            'appendices' => $this->whenLoaded('appendices', fn (): array => AppendixResource::collection($this->appendices)->resolve($request)),
            'appendices_count' => $this->whenCounted('appendices'),
        ];
    }
}
