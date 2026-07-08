<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use RuntimeException;
use Smalot\PdfParser\Parser;
use Spatie\PdfToText\Pdf;
use thiagoalessio\TesseractOCR\TesseractOCR;

class InvoiceTextExtractor
{
    public function extract(string $absolutePath, ?string $mimeType = null): string
    {
        $mimeType ??= mime_content_type($absolutePath) ?: '';

        $text = str_contains($mimeType, 'pdf')
            ? $this->extractPdf($absolutePath)
            : $this->extractImage($absolutePath);

        $text = trim(preg_replace('/[ \t]+/', ' ', $text) ?? '');

        if ($text === '') {
            throw new RuntimeException('OCR did not return any text.');
        }

        return $text;
    }

    public function extractUploadedFile(UploadedFile $file, string $storedPath): string
    {
        return $this->extract(storage_path('app/private/'.$storedPath), $file->getMimeType());
    }

    private function extractPdf(string $absolutePath): string
    {
        try {
            $text = (new Parser())->parseFile($absolutePath)->getText();

            if (trim($text) !== '') {
                return $text;
            }
        } catch (\Throwable) {
            // Fall through to pdftotext for scanned or parser-hostile PDFs.
        }

        $pdf = new Pdf(config('ocr.pdftotext_path'));

        return $pdf->setPdf($absolutePath)->text();
    }

    private function extractImage(string $absolutePath): string
    {
        return (new TesseractOCR($absolutePath))
            ->lang(config('ocr.tesseract_lang', 'pol+eng'))
            ->run();
    }
}
