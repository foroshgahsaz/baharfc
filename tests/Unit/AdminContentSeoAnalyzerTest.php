<?php

namespace Tests\Unit;

use App\Support\AdminContentSeoAnalyzer;
use PHPUnit\Framework\TestCase;

class AdminContentSeoAnalyzerTest extends TestCase
{
    public function test_requires_focus_keyword(): void
    {
        $checks = AdminContentSeoAnalyzer::analyze([
            'focus_keyword' => '',
            'primary_title' => 'عنوان',
            'meta_title' => 'عنوان تست',
            'meta_description' => str_repeat('a', 130),
            'content_html' => '<p>متن</p>',
        ]);

        $this->assertSame('focus_keyword', $checks[0]['id']);
        $this->assertSame('bad', $checks[0]['status']);
    }

    public function test_detects_focus_in_meta_and_intro(): void
    {
        $checks = AdminContentSeoAnalyzer::analyze([
            'focus_keyword' => 'خرید سرویس چینی',
            'primary_title' => 'محصول',
            'meta_title' => 'خرید سرویس چینی با بهترین قیمت',
            'meta_description' => 'در این صفحه خرید سرویس چینی را توضیح می‌دهیم و به نکات مهم اشاره می‌کنیم تا بهترین انتخاب را داشته باشید.',
            'content_html' => '<p>خرید سرویس چینی یکی از تصمیم‌های مهم آشپزخانه است.</p><p> پاراگراف دوم بدون عبارت اصلی می‌تواند ادامه دهد.</p><h2>خرید سرویس چینی و مقایسه</h2>',
            'short_text' => '',
        ]);

        $byId = [];
        foreach ($checks as $c) {
            $byId[$c['id']] = $c;
        }
        $this->assertSame('good', $byId['focus_in_meta_title']['status']);
        $this->assertSame('good', $byId['focus_in_intro']['status']);
        $this->assertSame('good', $byId['subheadings']['status']);
    }

    public function test_paragraph_without_keyword_flagged_when_multiple_paragraphs(): void
    {
        $focus = 'عبارات سئو ویژه';
        $checks = AdminContentSeoAnalyzer::analyze([
            'focus_keyword' => $focus,
            'primary_title' => 'ت',
            'meta_title' => $focus.' در عنوان',
            'meta_description' => str_repeat('جمله ', 40).$focus,
            'content_html' => '<p>پاراگراف اول '.$focus.' را دارد.</p><p>دومین پاراگراف کاملاً بی‌ربط است و فقط متن طولانی برای ارزیابی اضافه می‌کنیم تا شرط طول پاراگراف رد شود.</p><p>سومین پاراگراف هم '.$focus.' را دارد.</p>',
        ]);

        $byId = [];
        foreach ($checks as $c) {
            $byId[$c['id']] = $c;
        }
        $this->assertArrayHasKey('paragraphs_missing_keyword', $byId);
        $this->assertNotSame('', $byId['paragraphs_missing_keyword']['detail'] ?? '');
    }

    public function test_readability_runs_without_focus_keyword(): void
    {
        $full = AdminContentSeoAnalyzer::analyzeFull([
            'focus_keyword' => '',
            'primary_title' => '',
            'meta_title' => '',
            'meta_description' => '',
            'content_html' => '<p>این یک پاراگراف است. جملهٔ دوم هم هست. همچنین نکتهٔ دیگری وجود دارد.</p>',
        ]);

        $this->assertFalse($full['has_focus']);
        $this->assertSame('focus_keyword', $full['seo'][0]['id'] ?? null);
        $this->assertNotEmpty($full['readability']);
        $ids = array_column($full['readability'], 'id');
        $this->assertContains('read_avg_sentence', $ids);
        $this->assertContains('read_transitions', $ids);
    }
}
