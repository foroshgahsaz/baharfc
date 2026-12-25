<?php

namespace Tests\Unit;

use App\Support\BlogHtmlSanitizer;
use Tests\TestCase;

class BlogHtmlSanitizerTest extends TestCase
{
    public function test_it_preserves_font_size_spans_from_rich_editor(): void
    {
        $html = '<p><span style="font-size: 22px">بزرگ</span></p>';

        $clean = app(BlogHtmlSanitizer::class)->clean($html);

        $this->assertStringContainsString('font-size: 22px', $clean);
        $this->assertStringContainsString('بزرگ', $clean);
    }

    public function test_it_preserves_text_color_spans_from_rich_editor(): void
    {
        $html = '<p>سلام <span class="color" data-color="#dc2626" style="--color: #dc2626; --dark-color: #dc2626">قرمز</span></p>';

        $clean = app(BlogHtmlSanitizer::class)->clean($html);

        $this->assertStringContainsString('class="color"', $clean);
        $this->assertStringContainsString('data-color="#dc2626"', $clean);
        $this->assertStringContainsString('--color: #dc2626', $clean);
        $this->assertStringContainsString('قرمز', $clean);
    }
}
