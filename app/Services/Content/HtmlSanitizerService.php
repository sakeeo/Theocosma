<?php

namespace App\Services\Content;

use Stevebauman\Purify\Facades\Purify;

class HtmlSanitizerService
{
    public function clean(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $purified = Purify::clean($html);

        return is_string($purified) ? $purified : '';
    }
}
