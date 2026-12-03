<?php

namespace App\Actions\Invoices;

use App\Enums\LineItemSuggestionStatus;
use App\Jobs\ReadAppendixLineItem;
use App\Models\Invoice;
use Illuminate\Http\UploadedFile;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class AttachAppendix
{
    /**
     * Add the file to the end of the invoice's appendices and queue reading it for a line item suggestion.
     */
    public function handle(Invoice $invoice, UploadedFile $file): Media
    {
        $appendix = $invoice->addMedia($file)
            ->withCustomProperties([
                ReadAppendixLineItem::PROPERTY => ['status' => LineItemSuggestionStatus::Pending->value],
            ])
            ->toMediaCollection(Invoice::APPENDIX_COLLECTION);

        ReadAppendixLineItem::dispatch($appendix);

        return $appendix;
    }
}
