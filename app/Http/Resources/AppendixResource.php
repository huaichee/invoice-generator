<?php

namespace App\Http\Resources;

use App\Jobs\ReadAppendixLineItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @mixin Media
 */
class AppendixResource extends JsonResource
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
            'file_name' => $this->file_name,
            'mime_type' => $this->mime_type,
            'size' => $this->human_readable_size,
            'url' => route('invoices.appendices.show', [$this->model_id, $this->id]),
            'line_item_suggestion' => $this->getCustomProperty(ReadAppendixLineItem::PROPERTY),
        ];
    }
}
