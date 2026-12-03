<?php

namespace App\Actions\Invoices;

use App\Exceptions\AppendixUnreadableException;
use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use GdImage;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\PdfParserException;
use setasign\Fpdi\PdfParser\StreamReader;
use setasign\Fpdi\PdfReader\PdfReaderException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Builds the printable invoice: the invoice itself on A4 portrait, followed by
 * every appendix page or image laid out four per A4 portrait sheet, in a 2×2 grid.
 */
class ExportInvoicePdf
{
    private const float SHEET_WIDTH = 210.0;

    private const float SHEET_HEIGHT = 297.0;

    private const int COLUMNS = 2;

    private const int ROWS = 2;

    private const float SHEET_MARGIN = 10.0;

    private const float SLOT_GUTTER = 8.0;

    private const float CAPTION_HEIGHT = 5.0;

    private const float CAPTION_FONT_SIZE = 7.0;

    /**
     * Larger images are downscaled; 2000px across a half sheet is still above 300 DPI.
     */
    private const int MAX_IMAGE_PIXELS = 2000;

    /** @var list<string> */
    private array $temporaryFiles = [];

    /**
     * @return string The PDF document's bytes.
     */
    public function handle(Invoice $invoice): string
    {
        $invoice->loadMissing(['items', 'appendices']);

        $invoicePdf = Pdf::loadView('pdf.invoice', ['invoice' => $invoice])
            ->setPaper('a4')
            ->output();

        if ($invoice->appendices->isEmpty()) {
            return $invoicePdf;
        }

        try {
            $document = new Fpdi('P', 'mm', 'A4');
            $document->SetAutoPageBreak(false);
            $document->SetTitle("Invoice {$invoice->number}", true);
            $document->SetCreator(config()->string('app.name'), true);

            $this->appendPdfPages($document, $invoicePdf);
            $this->appendAppendixSheets($document, $this->collectAppendixItems($document, $invoice->appendices));

            return $document->Output('S');
        } finally {
            foreach ($this->temporaryFiles as $temporaryFile) {
                @unlink($temporaryFile);
            }

            $this->temporaryFiles = [];
        }
    }

    private function appendPdfPages(Fpdi $document, string $pdf): void
    {
        $pageCount = $document->setSourceFile(StreamReader::createByString($pdf));

        for ($pageNumber = 1; $pageNumber <= $pageCount; $pageNumber++) {
            $template = $document->importPage($pageNumber);
            $size = $this->templateSize($document, $template);

            $document->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $document->useTemplate($template);
        }
    }

    /**
     * Turn every appendix into the items that will be placed on the sheets: one per PDF page or image.
     *
     * @param  Collection<int, Media>  $appendices
     * @return list<array{caption: string, width: float, height: float, template?: string, image?: string}>
     */
    private function collectAppendixItems(Fpdi $document, Collection $appendices): array
    {
        $items = [];

        foreach ($appendices->values() as $index => $appendix) {
            $label = 'Appendix '.($index + 1).': '.$appendix->file_name;
            $path = $this->copyToTemporaryFile($appendix);

            if ($appendix->mime_type === 'application/pdf') {
                $pageCount = $this->openPdf($document, $path, $appendix->file_name);

                if ($pageCount < 1) {
                    throw AppendixUnreadableException::forFile($appendix->file_name);
                }

                for ($pageNumber = 1; $pageNumber <= $pageCount; $pageNumber++) {
                    try {
                        $template = $document->importPage($pageNumber);
                    } catch (PdfParserException|PdfReaderException $exception) {
                        throw AppendixUnreadableException::forFile($appendix->file_name, $exception);
                    }

                    $size = $this->templateSize($document, $template);

                    $items[] = [
                        'caption' => $pageCount > 1 ? "{$label} (page {$pageNumber} of {$pageCount})" : $label,
                        'width' => $size['width'],
                        'height' => $size['height'],
                        'template' => $template,
                    ];
                }

                continue;
            }

            [$imagePath, $width, $height] = $this->prepareImage($path, $appendix);

            $items[] = [
                'caption' => $label,
                'width' => (float) $width,
                'height' => (float) $height,
                'image' => $imagePath,
            ];
        }

        return $items;
    }

    /**
     * @param  list<array{caption: string, width: float, height: float, template?: string, image?: string}>  $items
     */
    private function appendAppendixSheets(Fpdi $document, array $items): void
    {
        $itemsPerSheet = self::COLUMNS * self::ROWS;
        $slotWidth = (self::SHEET_WIDTH - 2 * self::SHEET_MARGIN - (self::COLUMNS - 1) * self::SLOT_GUTTER) / self::COLUMNS;
        $slotHeight = (self::SHEET_HEIGHT - 2 * self::SHEET_MARGIN - (self::ROWS - 1) * self::SLOT_GUTTER) / self::ROWS;
        $contentHeight = $slotHeight - self::CAPTION_HEIGHT;

        foreach ($items as $index => $item) {
            $slot = $index % $itemsPerSheet;

            if ($slot === 0) {
                $document->AddPage('P', 'A4');
            }

            $slotLeft = self::SHEET_MARGIN + ($slot % self::COLUMNS) * ($slotWidth + self::SLOT_GUTTER);
            $slotTop = self::SHEET_MARGIN + intdiv($slot, self::COLUMNS) * ($slotHeight + self::SLOT_GUTTER);
            $contentTop = $slotTop + self::CAPTION_HEIGHT;

            $scale = min($slotWidth / $item['width'], $contentHeight / $item['height']);
            $width = $item['width'] * $scale;
            $height = $item['height'] * $scale;
            $left = $slotLeft + ($slotWidth - $width) / 2;

            $document->SetFont('Helvetica', '', self::CAPTION_FONT_SIZE);
            $document->SetTextColor(90, 90, 90);
            $document->SetXY($slotLeft, $slotTop);
            $document->Cell($slotWidth, self::CAPTION_HEIGHT - 1, $this->fitText($document, $this->toPdfText($item['caption']), $slotWidth), align: 'C');

            if (isset($item['template'])) {
                $document->useTemplate($item['template'], $left, $contentTop, $width, $height);
            } elseif (isset($item['image'])) {
                $document->Image($item['image'], $left, $contentTop, $width, $height);
            }

            $document->SetDrawColor(200, 200, 200);
            $document->SetLineWidth(0.2);
            $document->Rect($left, $contentTop, $width, $height);
        }
    }

    /**
     * Shorten the text with an ellipsis until it fits the width in the current font.
     */
    private function fitText(Fpdi $document, string $text, float $width): string
    {
        $ellipsis = "\x85";

        if ($document->GetStringWidth($text) <= $width) {
            return $text;
        }

        while ($text !== '' && $document->GetStringWidth($text.$ellipsis) > $width) {
            $text = substr($text, 0, -1);
        }

        return $text.$ellipsis;
    }

    /**
     * Open a PDF for importing. PDFs the free FPDI parser cannot read, such as those with
     * compressed cross-reference streams, are rewritten as PDF 1.4 with Ghostscript first.
     */
    private function openPdf(Fpdi $document, string $path, string $fileName): int
    {
        try {
            return $document->setSourceFile($path);
        } catch (PdfParserException) {
            // Fall through to the Ghostscript rewrite below.
        }

        $rewrittenPath = $this->temporaryPath('pdf');

        $result = Process::timeout(120)->run([
            config()->string('invoices.ghostscript_binary'),
            '-q',
            '-dNOPAUSE',
            '-dBATCH',
            '-dSAFER',
            // Without this, Ghostscript turns an unreadable file into a blank page and exits successfully.
            '-dPDFSTOPONERROR',
            '-sDEVICE=pdfwrite',
            '-dCompatibilityLevel=1.4',
            '-sOutputFile='.$rewrittenPath,
            $path,
        ]);

        if ($result->failed() || ! is_file($rewrittenPath) || filesize($rewrittenPath) === 0) {
            throw AppendixUnreadableException::forFile($fileName);
        }

        try {
            return $document->setSourceFile($rewrittenPath);
        } catch (PdfParserException $exception) {
            throw AppendixUnreadableException::forFile($fileName, $exception);
        }
    }

    /**
     * @return array{width: float, height: float, orientation: string}
     */
    private function templateSize(Fpdi $document, string $template): array
    {
        $size = $document->getTemplateSize($template);

        if (! is_array($size)) {
            throw new RuntimeException("The imported PDF page [{$template}] has no size.");
        }

        return [
            'width' => (float) $size['width'],
            'height' => (float) $size['height'],
            'orientation' => (string) $size['orientation'],
        ];
    }

    /**
     * Return an image FPDF can embed: upright, flattened onto white, 8-bit and not interlaced.
     *
     * @return array{0: string, 1: int, 2: int}
     */
    private function prepareImage(string $path, Media $appendix): array
    {
        $dimensions = @getimagesize($path);

        if ($dimensions === false) {
            throw AppendixUnreadableException::forFile($appendix->file_name);
        }

        [$width, $height] = $dimensions;
        $isJpeg = $appendix->mime_type === 'image/jpeg';
        $orientation = $isJpeg ? $this->exifOrientation($path) : 1;

        if ($isJpeg && $orientation === 1 && max($width, $height) <= self::MAX_IMAGE_PIXELS) {
            return [$path, $width, $height];
        }

        $contents = file_get_contents($path);
        $source = $contents === false ? false : @imagecreatefromstring($contents);

        if ($source === false) {
            throw AppendixUnreadableException::forFile($appendix->file_name);
        }

        $image = $this->flattenOntoWhite($this->applyOrientation($source, $orientation));

        if (max(imagesx($image), imagesy($image)) > self::MAX_IMAGE_PIXELS) {
            $image = imagesx($image) >= imagesy($image)
                ? imagescale($image, self::MAX_IMAGE_PIXELS)
                : imagescale($image, (int) round(imagesx($image) * self::MAX_IMAGE_PIXELS / imagesy($image)), self::MAX_IMAGE_PIXELS);

            if ($image === false) {
                throw AppendixUnreadableException::forFile($appendix->file_name);
            }
        }

        imageinterlace($image, false);

        $outputPath = $this->temporaryPath($isJpeg ? 'jpg' : 'png');
        $isJpeg ? imagejpeg($image, $outputPath, 90) : imagepng($image, $outputPath);

        return [$outputPath, imagesx($image), imagesy($image)];
    }

    private function exifOrientation(string $path): int
    {
        if (! function_exists('exif_read_data')) {
            return 1;
        }

        $exif = @exif_read_data($path);

        return is_array($exif) && is_int($exif['Orientation'] ?? null) ? $exif['Orientation'] : 1;
    }

    private function applyOrientation(GdImage $image, int $orientation): GdImage
    {
        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, $orientation === 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);
        }

        $rotated = match ($orientation) {
            3, 4 => imagerotate($image, 180, 0),
            5, 6 => imagerotate($image, -90, 0),
            7, 8 => imagerotate($image, 90, 0),
            default => $image,
        };

        return $rotated === false ? $image : $rotated;
    }

    private function flattenOntoWhite(GdImage $image): GdImage
    {
        $width = max(1, imagesx($image));
        $height = max(1, imagesy($image));
        $canvas = imagecreatetruecolor($width, $height);

        imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255));
        imagecopy($canvas, $image, 0, 0, 0, 0, $width, $height);

        return $canvas;
    }

    /**
     * Copy the appendix out of storage so it can be read from a local path whatever the disk.
     */
    private function copyToTemporaryFile(Media $appendix): string
    {
        $path = $this->temporaryPath(match ($appendix->mime_type) {
            'application/pdf' => 'pdf',
            'image/png' => 'png',
            default => 'jpg',
        });
        $target = fopen($path, 'wb');
        $source = $appendix->stream();

        if ($target === false) {
            throw AppendixUnreadableException::forFile($appendix->file_name);
        }

        stream_copy_to_stream($source, $target);
        fclose($target);
        fclose($source);

        return $path;
    }

    private function temporaryPath(string $extension): string
    {
        $directory = config()->string('invoices.temporary_directory');
        File::ensureDirectoryExists($directory);

        $path = $directory.DIRECTORY_SEPARATOR.'invoice-export-'.bin2hex(random_bytes(8)).'.'.$extension;

        $this->temporaryFiles[] = $path;

        return $path;
    }

    /**
     * FPDF's core fonts use Windows-1252, so captions are transliterated to it.
     */
    private function toPdfText(string $text): string
    {
        $converted = @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $text);

        return $converted === false ? $text : $converted;
    }
}
