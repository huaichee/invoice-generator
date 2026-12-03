<?php

use App\Jobs\ReadAppendixLineItem;
use App\Models\Invoice;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

beforeEach(function () {
    Storage::fake(config('invoices.appendix_disk'));
});

function appendixWithSuggestion(Invoice $invoice): Media
{
    return $invoice->addMedia(UploadedFile::fake()->image('water.png'))
        ->withCustomProperties([ReadAppendixLineItem::PROPERTY => ['status' => 'ready', 'description' => 'Water', 'amount' => '42.40']])
        ->toMediaCollection(Invoice::APPENDIX_COLLECTION);
}

it('shows the suggestion on the edit page', function () {
    $invoice = Invoice::factory()->withItems(1)->create();
    appendixWithSuggestion($invoice);

    $this
        ->get(route('invoices.edit', $invoice))
        ->assertInertia(fn (Assert $page) => $page
            ->where('invoice.appendices.0.line_item_suggestion', [
                'status' => 'ready',
                'description' => 'Water',
                'amount' => '42.40',
            ]),
        );
});

it('dismisses the suggestion', function () {
    $invoice = Invoice::factory()->create();
    $appendix = appendixWithSuggestion($invoice);

    $this
        ->delete(route('invoices.appendices.suggestion.destroy', [$invoice, $appendix]))
        ->assertRedirect();

    expect($appendix->fresh()->getCustomProperty(ReadAppendixLineItem::PROPERTY))->toBe([
        'status' => 'dismissed',
        'description' => 'Water',
        'amount' => '42.40',
    ]);
});

it('responds 404 when dismissing a suggestion through a different invoice', function () {
    $invoice = Invoice::factory()->create();
    $appendix = appendixWithSuggestion(Invoice::factory()->create());

    $this
        ->delete(route('invoices.appendices.suggestion.destroy', [$invoice, $appendix]))
        ->assertNotFound();

    expect($appendix->fresh()->getCustomProperty(ReadAppendixLineItem::PROPERTY)['status'])->toBe('ready');
});
