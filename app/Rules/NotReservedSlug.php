<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class NotReservedSlug implements ValidationRule
{
    /**
     * Exact 19 reserved slugs from PRD 10.3.
     *
     * @var list<string>
     */
    public const array RESERVED_SLUGS = [
        'admin',
        'login',
        'logout',
        'register',
        'password',
        'forgot-password',
        'reset-password',
        'verify-email',
        'blog',
        'contact/submit',
        'preview',
        'sitemap.xml',
        'robots.txt',
        'storage',
        'build',
        'assets',
        'up',
        'api',
        'livewire',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $normalized = strtolower(trim($value, " \t\n\r\0\x0B/"));

        if (in_array($normalized, self::RESERVED_SLUGS, true)) {
            $fail(sprintf('The %s "%s" is reserved by the system and cannot be used.', $attribute, $value));
        }
    }
}
