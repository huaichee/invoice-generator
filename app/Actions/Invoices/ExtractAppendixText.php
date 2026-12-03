<?php

namespace App\Actions\Invoices;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Reads the text of an appendix: a PDF's own text layer when it has one,
 * otherwise Tesseract OCR of the image or of the PDF's first rendered pages.
 */
class ExtractAppendixText
{
    /**
     * PDFs with less embedded text than this are treated as scans.
     */
    private const int MIN_TEXT_LAYER_CHARACTERS = 20;

    public function handle(Media $appendix): string
    {
        $workingDirectory = config()->string('invoices.temporary_directory').DIRECTORY_SEPARATOR.'ocr-'.Str::random(16);
        File::ensureDirectoryExists($workingDirectory);

        try {
            $path = $this->copyToWorkingDirectory($appendix, $workingDirectory);

            if ($appendix->mime_type !== 'application/pdf') {
                return $this->ocr($path);
            }

            $text = $this->pdfTextLayer($path);

            if (mb_strlen((string) preg_replace('/\s+/', '', $text)) >= self::MIN_TEXT_LAYER_CHARACTERS) {
                return $text;
            }

            return collect($this->renderPdfPages($path, $workingDirectory))
                ->map(fn (string $page): string => $this->ocr($page))
                ->implode("\n");
        } finally {
            File::deleteDirectory($workingDirectory);
        }
    }

    private function pdfTextLayer(string $path): string
    {
        $result = Process::timeout(60)->run([
            ...$this->ghostscript(),
            '-sDEVICE=txtwrite',
            '-sOutputFile=-',
            $path,
        ]);

        return $result->successful() ? $result->output() : '';
    }

    /**
     * @return list<string> The rendered page images, in page order.
     */
    private function renderPdfPages(string $path, string $workingDirectory): array
    {
        $result = Process::timeout(120)->run([
            ...$this->ghostscript(),
            '-sDEVICE=pnggray',
            '-r300',
            '-sOutputFile='.$workingDirectory.DIRECTORY_SEPARATOR.'page-%03d.png',
            $path,
        ]);

        if ($result->failed()) {
            throw new RuntimeException('Ghostscript could not render the PDF: '.$result->errorOutput());
        }

        $pages = glob($workingDirectory.DIRECTORY_SEPARATOR.'page-*.png') ?: [];
        sort($pages);

        return $pages;
    }

    /**
     * @return list<string>
     */
    private function ghostscript(): array
    {
        return [
            config()->string('invoices.ghostscript_binary'),
            '-q',
            '-dNOPAUSE',
            '-dBATCH',
            '-dSAFER',
            '-dPDFSTOPONERROR',
            '-dFirstPage=1',
            '-dLastPage='.config()->integer('invoices.ocr_max_pages'),
        ];
    }

    private function ocr(string $imagePath): string
    {
        $result = Process::timeout(120)->run([
            config()->string('invoices.tesseract_binary'),
            $imagePath,
            'stdout',
            '-l',
            config()->string('invoices.ocr_language'),
            // Read the page as one column so a row's label and amount stay on the same line.
            '--psm',
            '4',
        ]);

        if ($result->failed()) {
            throw new RuntimeException('Tesseract could not read the image: '.$result->errorOutput());
        }

        return $result->output();
    }

    private function copyToWorkingDirectory(Media $appendix, string $workingDirectory): string
    {
        $path = $workingDirectory.DIRECTORY_SEPARATOR.'appendix.'.match ($appendix->mime_type) {
            'application/pdf' => 'pdf',
            'image/png' => 'png',
            default => 'jpg',
        };

        $source = $appendix->stream();
        $target = fopen($path, 'wb');

        if ($target === false) {
            throw new RuntimeException("Could not write to [{$path}].");
        }

        stream_copy_to_stream($source, $target);
        fclose($target);
        fclose($source);

        return $path;
    }
}
