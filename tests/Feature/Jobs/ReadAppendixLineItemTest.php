<?php

use App\Enums\LineItemSuggestionStatus;
use App\Jobs\ReadAppendixLineItem;
use App\Models\Invoice;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

beforeEach(function () {
    Storage::fake(config('invoices.appendix_disk'));
    config(['invoices.temporary_directory' => storage_path('framework/testing/invoice-tmp')]);
    File::deleteDirectory(config('invoices.temporary_directory'));
});

afterEach(function () {
    File::deleteDirectory(config('invoices.temporary_directory'));
});

function appendixFromFixture(string $fixture): Media
{
    return Invoice::factory()->create()
        ->addMedia(base_path("tests/Fixtures/{$fixture}"))
        ->preservingOriginal()
        ->toMediaCollection(Invoice::APPENDIX_COLLECTION);
}

function skipUnlessInstalled(string $configKey): void
{
    $binary = config($configKey);

    if (Process::run([$binary, '--version'])->failed()) {
        test()->markTestSkipped("{$binary} is not installed.");
    }
}

it('stores the vendor and total read from an image appendix', function () {
    config(['invoices.tesseract_binary' => 'tesseract-fake']);
    Process::fake(['*tesseract-fake*' => Process::result("ACME HOSTING\nTotal Amount Due USD 30.00")]);
    $appendix = Invoice::factory()->create()
        ->addMedia(UploadedFile::fake()->image('hosting.png'))
        ->toMediaCollection(Invoice::APPENDIX_COLLECTION);

    ReadAppendixLineItem::dispatchSync($appendix);

    expect($appendix->fresh()->getCustomProperty(ReadAppendixLineItem::PROPERTY))->toBe([
        'status' => LineItemSuggestionStatus::Ready->value,
        'description' => 'Acme Hosting',
        'amount' => '30.00',
    ]);
    Process::assertRan(fn ($process) => str_contains(implode(' ', (array) $process->command), '-l eng'));
});

it('falls back to the file name and marks no match when no total is found', function () {
    config(['invoices.tesseract_binary' => 'tesseract-fake']);
    Process::fake(['*tesseract-fake*' => Process::result('12/11/2026')]);
    $appendix = Invoice::factory()->create()
        ->addMedia(UploadedFile::fake()->image('parking.jpg'))
        ->toMediaCollection(Invoice::APPENDIX_COLLECTION);

    ReadAppendixLineItem::dispatchSync($appendix);

    expect($appendix->fresh()->getCustomProperty(ReadAppendixLineItem::PROPERTY))->toBe([
        'status' => LineItemSuggestionStatus::NoMatch->value,
        'description' => 'parking',
        'amount' => null,
    ]);
});

it('marks the suggestion as failed when OCR fails', function () {
    config(['invoices.tesseract_binary' => 'tesseract-fake']);
    Process::fake(['*tesseract-fake*' => Process::result(errorOutput: 'Error opening data file', exitCode: 1)]);
    $appendix = Invoice::factory()->create()
        ->addMedia(UploadedFile::fake()->image('receipt.png'))
        ->toMediaCollection(Invoice::APPENDIX_COLLECTION);

    ReadAppendixLineItem::dispatchSync($appendix);

    expect($appendix->fresh()->getCustomProperty(ReadAppendixLineItem::PROPERTY))->toBe([
        'status' => LineItemSuggestionStatus::Failed->value,
    ]);
});

it('cleans up its working files', function () {
    config(['invoices.tesseract_binary' => 'tesseract-fake']);
    Process::fake(['*tesseract-fake*' => Process::result('Total 1.00')]);
    $appendix = Invoice::factory()->create()
        ->addMedia(UploadedFile::fake()->image('receipt.png'))
        ->toMediaCollection(Invoice::APPENDIX_COLLECTION);

    ReadAppendixLineItem::dispatchSync($appendix);

    expect(File::directories(config('invoices.temporary_directory')))->toBe([]);
});

it('reads a bill photo with Tesseract', function () {
    skipUnlessInstalled('invoices.tesseract_binary');
    $appendix = appendixFromFixture('water-bill.png');

    ReadAppendixLineItem::dispatchSync($appendix);

    expect($appendix->fresh()->getCustomProperty(ReadAppendixLineItem::PROPERTY))->toBe([
        'status' => LineItemSuggestionStatus::Ready->value,
        'description' => 'Air Selangor',
        'amount' => '42.40',
    ]);
});

it('renders a scanned PDF with Ghostscript and reads it with Tesseract', function () {
    skipUnlessInstalled('invoices.tesseract_binary');
    skipUnlessInstalled('invoices.ghostscript_binary');
    $appendix = appendixFromFixture('water-bill-scanned.pdf');

    ReadAppendixLineItem::dispatchSync($appendix);

    expect($appendix->fresh()->getCustomProperty(ReadAppendixLineItem::PROPERTY))->toBe([
        'status' => LineItemSuggestionStatus::Ready->value,
        'description' => 'Air Selangor',
        'amount' => '42.40',
    ]);
});

it('reads a PDF\'s text layer without OCR', function () {
    skipUnlessInstalled('invoices.ghostscript_binary');
    config(['invoices.tesseract_binary' => base_path('tests/Fixtures/missing-tesseract')]);
    $appendix = appendixFromFixture('two-page.pdf');

    ReadAppendixLineItem::dispatchSync($appendix);

    expect($appendix->fresh()->getCustomProperty(ReadAppendixLineItem::PROPERTY))->toBe([
        'status' => LineItemSuggestionStatus::NoMatch->value,
        'description' => 'Utility bill page 1',
        'amount' => null,
    ]);
});
