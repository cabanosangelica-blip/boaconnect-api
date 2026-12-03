<?php

namespace App\Services\DocumentRequest;

use InvalidArgumentException;
use thiagoalessio\TesseractOCR\TesseractOCR;

class DocumentImageOcrService
{
    /**
     * Extract text from a document photograph.
     */
    public function extract(string $imagePath): string
    {
        if (
            ! is_file($imagePath) ||
            ! is_readable($imagePath)
        ) {
            throw new InvalidArgumentException(
                'The document image does not exist or cannot be read.'
            );
        }

        return trim(
            (new TesseractOCR($imagePath))
                ->executable(
                    config('ocr.tesseract.path')
                )
                ->lang(
                    config('ocr.tesseract.language')
                )
                ->run()
        );
    }
}