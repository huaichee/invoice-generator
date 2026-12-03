<?php

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;

beforeEach(function () {
    Storage::fake(config('invoices.appendix_disk'));
});

/**
 * Read back the size of every page in the exported PDF.
 *
 * @return list<array{orientation: string, width: int, height: int}>
 */
function exportedPages(string $pdf): array
{
    $reader = new Fpdi;
    $pageCount = $reader->setSourceFile(StreamReader::createByString($pdf));
    $pages = [];

    for ($pageNumber = 1; $pageNumber <= $pageCount; $pageNumber++) {
        $size = $reader->getTemplateSize($reader->importPage($pageNumber));

        $pages[] = [
            'orientation' => $size['orientation'],
            'width' => (int) round($size['width']),
            'height' => (int) round($size['height']),
        ];
    }

    return $pages;
}

function attachFixture(Invoice $invoice, string $fixture): void
{
    $invoice->addMedia(base_path("tests/Fixtures/{$fixture}"))
        ->preservingOriginal()
        ->toMediaCollection(Invoice::APPENDIX_COLLECTION);
}

it('opens the invoice as a single A4 portrait page when there are no appendices', function () {
    $user = User::factory()->create();
    $invoice = Invoice::factory()->for($user)->withItems(3)->create(['number' => 'INV/0042']);

    $response = $this->actingAs($user)->get(route('invoices.pdf', $invoice));

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'inline; filename="Invoice INV-0042.pdf"');
    expect(exportedPages($response->getContent()))->toBe([
        ['orientation' => 'P', 'width' => 210, 'height' => 297],
    ]);
});

it('downloads the PDF as an attachment when requested', function () {
    $user = User::factory()->create();
    $invoice = Invoice::factory()->for($user)->withItems(1)->create(['number' => 'INV-0042']);

    $this->actingAs($user)
        ->get(route('invoices.pdf', [$invoice, 'download' => 1]))
        ->assertHeader('Content-Disposition', 'attachment; filename="Invoice INV-0042.pdf"');
});

it('places appendix pages and images two per A4 landscape page after the invoice', function (int $imageCount, int $expectedSheets) {
    $user = User::factory()->create();
    $invoice = Invoice::factory()->for($user)->withItems(1)->create();
    attachFixture($invoice, 'two-page.pdf');

    for ($number = 1; $number <= $imageCount; $number++) {
        $invoice->addMedia(UploadedFile::fake()->image("receipt-{$number}.jpg", 600, 900))
            ->toMediaCollection(Invoice::APPENDIX_COLLECTION);
    }

    $response = $this->actingAs($user)->get(route('invoices.pdf', $invoice));

    $response->assertOk();
    expect(exportedPages($response->getContent()))->toBe([
        ['orientation' => 'P', 'width' => 210, 'height' => 297],
        ...array_fill(0, $expectedSheets, ['orientation' => 'L', 'width' => 297, 'height' => 210]),
    ]);
})->with([
    'two PDF pages fill one sheet' => [0, 1],
    'an odd item gets a sheet of its own' => [1, 2],
    'four items fill two sheets' => [2, 2],
]);

it('includes PNG images with transparency', function () {
    $user = User::factory()->create();
    $invoice = Invoice::factory()->for($user)->withItems(1)->create();
    $image = imagecreatetruecolor(40, 60);
    imagesavealpha($image, true);
    imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
    ob_start();
    imagepng($image);
    $invoice->addMediaFromString((string) ob_get_clean())
        ->usingFileName('transparent.png')
        ->toMediaCollection(Invoice::APPENDIX_COLLECTION);

    $response = $this->actingAs($user)->get(route('invoices.pdf', $invoice));

    expect(exportedPages($response->getContent()))->toHaveCount(2);
});

it('rewrites PDFs with compressed cross-reference streams using Ghostscript', function () {
    $ghostscript = config('invoices.ghostscript_binary');

    if (Process::run([$ghostscript, '--version'])->failed()) {
        $this->markTestSkipped("Ghostscript ({$ghostscript}) is not installed.");
    }

    $user = User::factory()->create();
    $invoice = Invoice::factory()->for($user)->withItems(1)->create();
    attachFixture($invoice, 'two-page-compressed-xref.pdf');

    $response = $this->actingAs($user)->get(route('invoices.pdf', $invoice));

    $response->assertOk();
    expect(array_column(exportedPages($response->getContent()), 'orientation'))->toBe(['P', 'L']);
});

it('returns to the invoice with an error when an appendix cannot be read', function () {
    $user = User::factory()->create();
    $invoice = Invoice::factory()->for($user)->withItems(1)->create();
    $invoice->addMediaFromString("%PDF-1.4\nthis is not really a PDF")
        ->usingFileName('broken.pdf')
        ->toMediaCollection(Invoice::APPENDIX_COLLECTION);

    $this->actingAs($user)
        ->get(route('invoices.pdf', $invoice))
        ->assertRedirect(route('invoices.show', $invoice))
        ->assertInertiaFlash('toast', [
            'type' => 'error',
            'message' => 'The appendix "broken.pdf" could not be read. It may be password-protected or damaged.',
        ]);
});
