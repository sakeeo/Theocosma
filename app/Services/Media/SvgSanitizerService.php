<?php

namespace App\Services\Media;

use enshrined\svgSanitize\Sanitizer;
use Illuminate\Validation\ValidationException;

class SvgSanitizerService
{
    public function sanitize(string $rawSvg): string
    {
        $sanitizer = new Sanitizer;
        $sanitizer->removeRemoteReferences(true);
        $sanitizer->minify(false);

        $clean = $sanitizer->sanitize($rawSvg);

        if (! is_string($clean) || trim($clean) === '') {
            throw ValidationException::withMessages([
                'file' => 'The uploaded SVG file is invalid or could not be sanitized.',
            ]);
        }

        return $clean;
    }
}
