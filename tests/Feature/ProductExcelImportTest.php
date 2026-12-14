<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Catalog\ProductExcelImportService;
use App\Support\Spreadsheet\SimpleXlsxReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductExcelImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_simple_xlsx_reader_parses_sample_file(): void
    {
        $path = resource_path('import-templates/product-import-sample.xlsx');
        $sheet = app(SimpleXlsxReader::class)->read($path);

        $this->assertContains('code', $sheet['headers']);
        $this->assertNotEmpty($sheet['rows']);
        $this->assertSame('5114', (string) ($sheet['rows'][0]['code'] ?? ''));
    }

    public function test_excel_import_updates_only_present_columns_and_keeps_description(): void
    {
        $product = Product::query()->create([
            'name' => 'پرادا چهارخونه کلاه دار',
            'slug' => 'prada-coat',
            'type' => ProductType::Simple,
            'price' => 50_000_000,
            'description' => '<p>توضیح ثابت سایت</p>',
            'is_active' => true,
        ]);

        $product->update(['import_code' => '5114']);

        ProductVariant::query()->create([
            'product_id' => $product->id,
            'sku' => '5114-سرمه-ای-48',
            'name' => 'سرمه ای / 48',
            'price' => 50_000_000,
            'stock' => 1,
            'options' => ['color' => 'سرمه ای', 'size' => '48'],
            'is_active' => true,
        ]);

        $path = resource_path('import-templates/product-import-sample.xlsx');
        $this->assertFileExists($path);

        $result = app(ProductExcelImportService::class)->import($path, allowCreate: true);

        $this->assertGreaterThanOrEqual(1, $result['variants_updated']);
        $variant = ProductVariant::query()->where('sku', '5114-سرمه-ای-48')->firstOrFail();
        $this->assertSame(70_000_000, (int) $variant->price);
        $this->assertSame('<p>توضیح ثابت سایت</p>', $product->fresh()->description);
    }

    public function test_admin_can_open_product_excel_import_page(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get('/admin/product-excel-import')
            ->assertOk();
    }
}
