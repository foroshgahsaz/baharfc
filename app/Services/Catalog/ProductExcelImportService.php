<?php

namespace App\Services\Catalog;

use App\Enums\ProductType;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductExcelImportLog;
use App\Models\ProductVariant;
use App\Support\JalaliDate;
use App\Support\SchemaGuard;
use App\Support\Spreadsheet\SimpleXlsxReader;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

final class ProductExcelImportService
{
    /**
     * @var array<string, string>
     */
    private const HEADER_ALIASES = [
        'price' => 'price',
        'unit' => 'unit',
        'count' => 'stock',
        'title' => 'title',
        'code' => 'code',
        'color' => 'color',
        'size' => 'size',
        'category' => 'category',
        '?' => 'barcode',
        'barcode' => 'barcode',
        'کد' => 'code',
        'عنوان' => 'title',
        'قیمت' => 'price',
        'تعداد' => 'stock',
        'موجودی' => 'stock',
        'رنگ' => 'color',
        'سایز' => 'size',
        'دسته' => 'category',
        'دسته بندی' => 'category',
        'category' => 'category',
    ];

    public function __construct(
        private SimpleXlsxReader $reader,
    ) {}

    /**
     * @return array{
     *   rows_total: int,
     *   variants_created: int,
     *   variants_updated: int,
     *   products_created: int,
     *   skipped: int,
     *   errors: list<string>,
     *   log_id: int|null
     * }
     */
    public function import(
        string $path,
        bool $allowCreate = true,
        ?int $defaultCategoryId = null,
        ?int $userId = null,
        ?string $fileName = null,
    ): array {
        $sheet = $this->reader->read($path);
        $presentFields = $this->presentFields($sheet['headers']);

        if (! in_array('code', $presentFields, true)) {
            throw new RuntimeException('ستون code (کد محصول) در ردیف اول فایل الزامی است.');
        }

        $stats = [
            'rows_total' => count($sheet['rows']),
            'variants_created' => 0,
            'variants_updated' => 0,
            'products_created' => 0,
            'skipped' => 0,
            'errors' => [],
            'log_id' => null,
        ];

        DB::transaction(function () use ($sheet, $presentFields, $allowCreate, $defaultCategoryId, $userId, $fileName, &$stats): void {
            foreach ($sheet['rows'] as $line => $rawRow) {
                $rowNumber = $line + 2;
                $row = $this->normalizeRow($rawRow, $presentFields);

                $productCode = $row['code'] ?? null;
                if ($productCode === null || $productCode === '') {
                    $stats['skipped']++;
                    $stats['errors'][] = "ردیف {$rowNumber}: code خالی است.";

                    continue;
                }

                $productCode = (string) $productCode;
                $variant = $this->findVariant($productCode, $row, $presentFields);

                if ($variant !== null) {
                    $this->updateExisting($variant, $row, $presentFields);
                    $stats['variants_updated']++;

                    continue;
                }

                if (! $allowCreate) {
                    $stats['skipped']++;
                    $stats['errors'][] = "ردیف {$rowNumber}: تنوع (code/color/size) یافت نشد و ایجاد غیرفعال است.";

                    continue;
                }

                $product = $this->resolveProduct($productCode, $row, $presentFields, $defaultCategoryId, $stats);
                if ($product === null) {
                    $stats['skipped']++;
                    $stats['errors'][] = "ردیف {$rowNumber}: برای ایجاد، ستون title لازم است.";

                    continue;
                }

                $this->createVariant($product, $row, $presentFields, $productCode);
                $stats['variants_created']++;
                $this->syncProductPriceFromVariants($product, $presentFields);
            }

            $stats['log_id'] = $this->recordLog($stats, $userId, $fileName);
        });

        return $stats;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<string>  $presentFields
     */
    private function findVariant(string $productCode, array $row, array $presentFields): ?ProductVariant
    {
        $product = $this->findProduct($productCode, $row);
        if ($product === null) {
            return null;
        }

        $product->load('variants');

        foreach ($product->variants as $variant) {
            if ($this->variantMatchesRow($variant, $row, $presentFields)) {
                return $variant;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function findProduct(string $productCode, array $row): ?Product
    {
        if (SchemaGuard::hasColumn('products', 'import_code')) {
            $byCode = Product::query()->where('import_code', $productCode)->first();
            if ($byCode !== null) {
                return $byCode;
            }
        }

        if (filled($row['title'] ?? null)) {
            return Product::query()->where('name', (string) $row['title'])->first();
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<string>  $presentFields
     */
    private function variantMatchesRow(ProductVariant $variant, array $row, array $presentFields): bool
    {
        $options = is_array($variant->options) ? $variant->options : [];

        if (in_array('color', $presentFields, true) && filled($row['color'] ?? null)) {
            if (! $this->optionValueEquals($options, 'color', (string) $row['color'])) {
                return false;
            }
        }

        if (in_array('size', $presentFields, true) && filled($row['size'] ?? null)) {
            if (! $this->optionValueEquals($options, 'size', (string) $row['size'])) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function optionValueEquals(array $options, string $key, string $expected): bool
    {
        $aliases = match ($key) {
            'color' => ['color', 'رنگ'],
            'size' => ['size', 'سایز'],
            default => [$key],
        };

        $expectedNorm = $this->normalizeToken($expected);

        foreach ($aliases as $alias) {
            if (! isset($options[$alias])) {
                continue;
            }
            if ($this->normalizeToken((string) $options[$alias]) === $expectedNorm) {
                return true;
            }
        }

        return false;
    }

    private function normalizeToken(string $value): string
    {
        return mb_strtolower(trim(str_replace('‌', '', $value)));
    }

    /**
     * @param  array<string, mixed>  $stats
     */
    private function recordLog(array $stats, ?int $userId, ?string $fileName): ?int
    {
        if (! SchemaGuard::hasTable('product_excel_import_logs')) {
            return null;
        }

        $log = ProductExcelImportLog::query()->create([
            'user_id' => $userId,
            'file_name' => $fileName,
            'rows_total' => $stats['rows_total'],
            'variants_created' => $stats['variants_created'],
            'variants_updated' => $stats['variants_updated'],
            'products_created' => $stats['products_created'],
            'skipped' => $stats['skipped'],
            'errors' => array_slice($stats['errors'], 0, 50),
        ]);

        return $log->id;
    }

    /**
     * @param  list<string>  $headers
     * @return list<string>
     */
    private function presentFields(array $headers): array
    {
        $fields = [];
        foreach ($headers as $header) {
            $normalized = $this->mapHeader($header);
            if ($normalized !== null) {
                $fields[] = $normalized;
            }
        }

        return array_values(array_unique($fields));
    }

    private function mapHeader(string $header): ?string
    {
        $trimmed = trim($header);
        if ($trimmed === '') {
            return null;
        }

        $lower = mb_strtolower($trimmed);

        return self::HEADER_ALIASES[$lower] ?? self::HEADER_ALIASES[$trimmed] ?? null;
    }

    /**
     * @param  array<string, string|null>  $rawRow
     * @param  list<string>  $presentFields
     * @return array<string, mixed>
     */
    private function normalizeRow(array $rawRow, array $presentFields): array
    {
        $mapped = [];
        foreach ($rawRow as $header => $value) {
            $field = $this->mapHeader((string) $header);
            if ($field === null) {
                continue;
            }
            $mapped[$field] = $value;
        }

        $result = [];
        foreach ($presentFields as $field) {
            if (! array_key_exists($field, $mapped)) {
                continue;
            }
            $result[$field] = $this->castField($field, $mapped[$field]);
        }

        if (isset($result['code'])) {
            $result['code'] = (string) $result['code'];
        }

        return $result;
    }

    private function castField(string $field, mixed $value): mixed
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        if ($field === 'price' || $field === 'stock') {
            return $this->parseIntegerAmount((string) $value);
        }

        return is_string($value) ? trim($value) : $value;
    }

    private function parseIntegerAmount(string $value): ?int
    {
        $normalized = JalaliDate::toEnglishDigits(trim($value));
        $digits = preg_replace('/[^\d]/', '', $normalized);

        return $digits === '' ? null : (int) $digits;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<string>  $presentFields
     */
    private function updateExisting(ProductVariant $variant, array $row, array $presentFields): void
    {
        $variantUpdates = [];

        if (in_array('price', $presentFields, true) && array_key_exists('price', $row) && $row['price'] !== null) {
            $variantUpdates['price'] = (int) $row['price'];
        }

        if (in_array('stock', $presentFields, true) && array_key_exists('stock', $row) && $row['stock'] !== null) {
            $variantUpdates['stock'] = max(0, (int) $row['stock']);
        }

        if ($this->shouldTouchVariantName($presentFields)) {
            $name = $this->buildVariantName($row, $presentFields, (string) $variant->sku);
            if ($name !== '') {
                $variantUpdates['name'] = $name;
            }
        }

        if (in_array('color', $presentFields, true) || in_array('size', $presentFields, true) || in_array('barcode', $presentFields, true) || in_array('unit', $presentFields, true)) {
            $options = is_array($variant->options) ? $variant->options : [];
            $variantUpdates['options'] = $this->mergeOptions($options, $row, $presentFields);
        }

        if ($variantUpdates !== []) {
            $variant->update($variantUpdates);
        }

        $product = $variant->product;
        if ($product === null) {
            return;
        }

        $productUpdates = [];
        if (in_array('title', $presentFields, true) && array_key_exists('title', $row) && filled($row['title'])) {
            $productUpdates['name'] = (string) $row['title'];
        }

        if ($productUpdates !== []) {
            $product->update($productUpdates);
        }

        $this->syncProductPriceFromVariants($product, $presentFields);
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<string>  $presentFields
     */
    private function resolveProduct(string $productCode, array $row, array $presentFields, ?int $defaultCategoryId, array &$stats): ?Product
    {
        $existing = $this->findProduct($productCode, $row);
        if ($existing !== null) {
            $existing->load('variants');

            return $existing;
        }

        if (! in_array('title', $presentFields, true) || ! filled($row['title'] ?? null)) {
            return null;
        }

        $title = (string) $row['title'];
        $categoryId = $this->resolveCategoryId($row, $presentFields) ?? $defaultCategoryId;

        $productData = [
            'name' => $title,
            'slug' => $this->uniqueSlug($title),
            'type' => $this->hasVariationColumns($presentFields) ? ProductType::Variable : ProductType::Simple,
            'price' => in_array('price', $presentFields, true) && isset($row['price']) ? (int) $row['price'] : 0,
            'is_active' => true,
        ];

        if (SchemaGuard::hasColumn('products', 'import_code')) {
            $productData['import_code'] = $productCode;
        }

        if ($categoryId) {
            $productData['category_id'] = $categoryId;
        }

        $product = Product::query()->create($productData);
        $stats['products_created']++;

        return $product;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<string>  $presentFields
     */
    private function resolveCategoryId(array $row, array $presentFields): ?int
    {
        if (! in_array('category', $presentFields, true) || ! filled($row['category'] ?? null)) {
            return null;
        }

        $name = (string) $row['category'];
        $category = Category::query()->where('name', $name)->where('is_active', true)->first();

        return $category?->id;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<string>  $presentFields
     */
    private function createVariant(Product $product, array $row, array $presentFields, string $productCode): void
    {
        if ($product->type !== ProductType::Variable) {
            $product->update(['type' => ProductType::Variable]);
        }

        $variantSku = $this->buildVariantSku($productCode, $row, $presentFields);
        $variantData = [
            'product_id' => $product->id,
            'sku' => $variantSku,
            'name' => $this->buildVariantName($row, $presentFields, $variantSku),
            'price' => in_array('price', $presentFields, true) && isset($row['price']) ? (int) $row['price'] : (int) $product->price,
            'stock' => in_array('stock', $presentFields, true) && isset($row['stock']) ? max(0, (int) $row['stock']) : 0,
            'options' => $this->mergeOptions([], $row, $presentFields),
            'is_active' => true,
            'sort_order' => (int) $product->variants()->count(),
        ];

        ProductVariant::query()->create($variantData);
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<string>  $presentFields
     */
    private function buildVariantSku(string $productCode, array $row, array $presentFields): string
    {
        $parts = [$productCode];
        if (in_array('color', $presentFields, true) && filled($row['color'] ?? null)) {
            $parts[] = $this->slugToken((string) $row['color']);
        }
        if (in_array('size', $presentFields, true) && filled($row['size'] ?? null)) {
            $parts[] = $this->slugToken((string) $row['size']);
        }

        return implode('-', $parts);
    }

    private function slugToken(string $value): string
    {
        $token = Str::slug($value, '-', 'fa');

        return $token !== '' ? $token : (preg_replace('/\s+/u', '-', trim($value)) ?: 'x');
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<string>  $presentFields
     */
    private function mergeOptions(array $existing, array $row, array $presentFields): array
    {
        $options = $existing;

        foreach (['color' => 'color', 'size' => 'size', 'barcode' => 'barcode', 'unit' => 'unit'] as $field => $key) {
            if (! in_array($field, $presentFields, true)) {
                continue;
            }
            if (! array_key_exists($field, $row) || $row[$field] === null || $row[$field] === '') {
                continue;
            }
            $options[$key] = (string) $row[$field];
            if ($key === 'color') {
                $options['رنگ'] = (string) $row[$field];
            }
            if ($key === 'size') {
                $options['سایز'] = (string) $row[$field];
            }
        }

        return $options;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<string>  $presentFields
     */
    private function buildVariantName(array $row, array $presentFields, string $fallback): string
    {
        $parts = [];
        if (in_array('color', $presentFields, true) && filled($row['color'] ?? null)) {
            $parts[] = (string) $row['color'];
        }
        if (in_array('size', $presentFields, true) && filled($row['size'] ?? null)) {
            $parts[] = (string) $row['size'];
        }

        return $parts !== [] ? implode(' / ', $parts) : $fallback;
    }

    /**
     * @param  list<string>  $presentFields
     */
    private function shouldTouchVariantName(array $presentFields): bool
    {
        return in_array('color', $presentFields, true) || in_array('size', $presentFields, true);
    }

    /**
     * @param  list<string>  $presentFields
     */
    private function hasVariationColumns(array $presentFields): bool
    {
        return in_array('color', $presentFields, true) || in_array('size', $presentFields, true);
    }

    private function syncProductPriceFromVariants(Product $product, array $presentFields): void
    {
        if (! in_array('price', $presentFields, true)) {
            return;
        }

        $min = $product->variants()->min('price');
        if ($min === null) {
            return;
        }

        $product->update(['price' => (int) $min]);
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title, '-', 'fa');
        if ($base === '') {
            $base = 'product-'.Str::lower(Str::random(8));
        }

        $slug = $base;
        $suffix = 2;
        while (Product::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
