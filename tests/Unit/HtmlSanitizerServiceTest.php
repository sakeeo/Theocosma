<?php

namespace Tests\Unit;

use App\Services\Content\HtmlSanitizerService;
use Tests\TestCase;

class HtmlSanitizerServiceTest extends TestCase
{
    public function test_strips_script_tags_and_inline_event_handlers(): void
    {
        $sanitizer = app(HtmlSanitizerService::class);

        $dirty = '<p>Hello</p><script>alert(1)</script><img src="https://example.com/a.jpg" onerror="alert(1)" alt="Pic">';
        $clean = $sanitizer->clean($dirty);

        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('alert(1)', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringContainsString('<p>Hello</p>', $clean);
        $this->assertStringContainsString('<img', $clean);
    }

    public function test_strips_javascript_uris_from_links(): void
    {
        $sanitizer = app(HtmlSanitizerService::class);

        $dirty = '<p><a href="javascript:alert(1)">Click me</a></p>';
        $clean = $sanitizer->clean($dirty);

        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringContainsString('Click me', $clean);
    }

    public function test_preserves_whitelisted_formatting_tags(): void
    {
        $sanitizer = app(HtmlSanitizerService::class);

        $html = '<h2>Heading</h2><h3>Sub</h3><h4>Minor</h4><p><strong>Bold</strong> <em>Italic</em> <u>Under</u></p><ul><li>Item</li></ul><ol><li>Num</li></ol><blockquote>Quote</blockquote><img src="https://example.com/photo.webp" alt="Photo" width="800" height="600">';
        $clean = $sanitizer->clean($html);

        foreach (['<h2>Heading</h2>', '<h3>Sub</h3>', '<h4>Minor</h4>', '<strong>Bold</strong>', '<em>Italic</em>', '<u>Under</u>', '<ul><li>Item</li></ul>', '<ol><li>Num</li></ol>', '<blockquote>Quote</blockquote>', '<img'] as $expected) {
            $this->assertStringContainsString($expected, $clean);
        }
    }

    public function test_adds_noopener_noreferrer_to_blank_target_links(): void
    {
        $sanitizer = app(HtmlSanitizerService::class);

        $dirty = '<p><a href="https://example.com" target="_blank">External</a></p>';
        $clean = $sanitizer->clean($dirty);

        $this->assertStringContainsString('target="_blank"', $clean);
        $this->assertStringContainsString('noopener', $clean);
        $this->assertStringContainsString('noreferrer', $clean);
    }
}
