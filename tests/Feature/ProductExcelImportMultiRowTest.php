<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Catalog\ProductExcelImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductExcelImportMultiRowTest extends TestCase
{
    use RefreshDatabase;

    public function test_same_product_code_with_color_and_size_creates_distinct_variants(): void
    {
        $path = $this->writeSheet([
            ['price', 'unit', 'count', 'title', 'code', 'color', 'size', 'category'],
            ['70000000', 'عدد', '1', 'پرادا', '5114', 'سرمه ای', '48', 'لباس زنانه'],
            ['70000000', 'عدد', '2', 'پرادا', '5114', 'مشکی', '50', 'لباس زنانه'],
        ]);

        $result = app(ProductExcelImportService::class)->import($path);

        $this->assertSame(2, $result['variants_created']);
        $product = Product::query()->where('import_code', '5114')->first();
        $this->assertNotNull($product);
        $this->assertSame(ProductType::Variable, $product->type);
        $this->assertSame(2, $product->variants()->count());
    }

    public function test_reimport_updates_stock_without_duplicating_variants(): void
    {
        $product = Product::factory()->create([
            'name' => 'پرادا',
            'import_code' => '5114',
            'type' => ProductType::Variable,
        ]);
        ProductVariant::query()->create([
            'product_id' => $product->id,
            'sku' => '5114-سرمه-ای-48',
            'name' => 'سرمه ای / 48',
            'price' => 1,
            'stock' => 1,
            'options' => ['color' => 'سرمه ای', 'size' => '48'],
            'is_active' => true,
        ]);

        $path = $this->writeSheet([
            ['price', 'count', 'title', 'code', 'color', 'size'],
            ['70000000', '5', 'پرادا', '5114', 'سرمه ای', '48'],
        ]);

        $result = app(ProductExcelImportService::class)->import($path);

        $this->assertSame(1, $result['variants_updated']);
        $this->assertSame(0, $result['variants_created']);
        $this->assertSame(5, (int) $product->variants()->first()->fresh()->stock);
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private function writeSheet(array $rows): string
    {
        $dir = storage_path('framework/testing');
        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $path = $dir.'/import-'.uniqid('', true).'.xlsx';
        $shared = '';
        foreach ($rows as $row) {
            foreach ($row as $cell) {
                $shared .= '<si><t>'.htmlspecialchars($cell, ENT_XML1).'</t></si>';
            }
        }

        $sheetRows = '';
        $rowIndex = 1;
        $stringIndex = 0;
        foreach ($rows as $row) {
            $cells = '';
            $col = 0;
            foreach ($row as $cell) {
                $colLetter = chr(65 + $col);
                $cells .= '<c r="'.$colLetter.$rowIndex.'" t="s"><v>'.$stringIndex.'</v></c>';
                $stringIndex++;
                $col++;
            }
            $sheetRows .= '<row r="'.$rowIndex.'">'.$cells.'</row>';
            $rowIndex++;
        }

        $zip = new \ZipArchive;
        $zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Sheet1" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/></Relationships>');
        $zip->addFromString('xl/sharedStrings.xml', '<?xml version="1.0" encoding="UTF-8"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="'.$stringIndex.'" uniqueCount="'.$stringIndex.'">'.$shared.'</sst>');
        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$sheetRows.'</sheetData></worksheet>');
        $zip->close();

        return $path;
    }
}
