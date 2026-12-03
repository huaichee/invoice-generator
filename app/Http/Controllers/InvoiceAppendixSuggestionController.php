<?php

namespace App\Http\Controllers;

use App\Enums\LineItemSuggestionStatus;
use App\Jobs\ReadAppendixLineItem;
use App\Models\Invoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class InvoiceAppendixSuggestionController extends Controller
{
    /**
     * Dismiss the line item suggested from the appendix.
     */
    public function destroy(Invoice $invoice, Media $appendix): RedirectResponse
    {
        Gate::authorize('update', $invoice);

        $appendix->setCustomProperty(ReadAppendixLineItem::PROPERTY, [
            ...(array) $appendix->getCustomProperty(ReadAppendixLineItem::PROPERTY, []),
            'status' => LineItemSuggestionStatus::Dismissed->value,
        ])->save();

        return back();
    }
}
