<?php

use App\Enums\ContentStatus;
use App\Enums\MenuTarget;
use App\Enums\SubmissionStatus;

test('content status enum has expected backing values', function (): void {
    expect(ContentStatus::Draft->value)->toBe('draft')
        ->and(ContentStatus::Published->value)->toBe('published')
        ->and(array_column(ContentStatus::cases(), 'value'))->toBe(['draft', 'published']);
});

test('submission status enum has expected backing values', function (): void {
    expect(SubmissionStatus::New->value)->toBe('new')
        ->and(SubmissionStatus::Read->value)->toBe('read')
        ->and(SubmissionStatus::Replied->value)->toBe('replied')
        ->and(SubmissionStatus::Spam->value)->toBe('spam')
        ->and(array_column(SubmissionStatus::cases(), 'value'))->toBe(['new', 'read', 'replied', 'spam']);
});

test('menu target enum has expected backing values', function (): void {
    expect(MenuTarget::Self->value)->toBe('_self')
        ->and(MenuTarget::Blank->value)->toBe('_blank')
        ->and(array_column(MenuTarget::cases(), 'value'))->toBe(['_self', '_blank']);
});
