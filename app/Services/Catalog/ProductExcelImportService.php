<?php

namespace App\Services\Catalog;

use App\Enums\ProductType;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\JalaliDate;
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
        '?' => 'barcode',
        'barcode' => 'barcode',
        'کد' => 'code',
        'عنوان' => 'title',
        'قیمت' => 'price',
        'تعداد' => 'stock',
        'موجودی' => 'stock',
        'رنگ' => 'color',
        'سایز' => 'size',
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
     *   errors: list<string>
     * }
     */
    public function import(string $path, bool $allowCreate = true, ?int $defaultCategoryId = null): array
    {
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
        ];

        DB::transaction(function () use ($sheet, $presentFields, $allowCreate, $defaultCategoryId, &$stats): void {
            foreach ($sheet['rows'] as $line => $rawRow) {
                $rowNumber = $line + 2;
                $row = $this->normalizeRow($rawRow, $presentFields);

                $code = $row['code'] ?? null;
                if ($code === null || $code === '') {
                    $stats['skipped']++;
                    $stats['errors'][] = "ردیف {$rowNumber}: code خالی است.";

                    continue;
                }

                $variant = ProductVariant::query()->where('sku', $code)->first();

                if ($variant !== null) {
                    $this->updateExisting($variant, $row, $presentFields);
                    $stats['variants_updated']++;

                    continue;
                }

                if (! $allowCreate) {
                    $stats['skipped']++;
                    $stats['errors'][] = "ردیف {$rowNumber}: کد {$code} یافت نشد و ایجاد جدید غیرفعال است.";

                    continue;
                }

                $product = $this->resolveProductForNewRow($row, $presentFields, $defaultCategoryId, $stats);
                if ($product === null) {
                    $stats['skipped']++;
                    $stats['errors'][] = "ردیف {$rowNumber}: برای ایجاد، ستون title لازم است.";

                    continue;
                }

                $this->createVariant($product, $row, $presentFields);
                $stats['variants_created']++;
                $this->syncProductPriceFromVariants($product, $presentFields);
            }
        });

        return $stats;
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

        if ($field === 'price') {
            return $this->parseIntegerAmount((string) $value);
        }

        if ($field === 'stock') {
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
    private function resolveProductForNewRow(array $row, array $presentFields, ?int $defaultCategoryId, array &$stats): ?Product
    {
        if (! in_array('title', $presentFields, true) || ! filled($row['title'] ?? null)) {
            return null;
        }

        $title = (string) $row['title'];
        $product = Product::query()->where('name', $title)->first();

        if ($product !== null) {
            if ($defaultCategoryId && $product->category_id === null) {
                $product->update(['category_id' => $defaultCategoryId]);
            }

            return $product;
        }

        $productData = [
            'name' => $title,
            'slug' => $this->uniqueSlug($title),
            'type' => $this->hasVariationColumns($presentFields) ? ProductType::Variable : ProductType::Simple,
            'price' => in_array('price', $presentFields, true) && isset($row['price']) ? (int) $row['price'] : 0,
            'is_active' => true,
        ];

        if ($defaultCategoryId) {
            $productData['category_id'] = $defaultCategoryId;
        }

        $product = Product::query()->create($productData);
        $stats['products_created']++;

        return $product;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<string>  $presentFields
     */
    private function createVariant(Product $product, array $row, array $presentFields): void
    {
        if ($product->type !== ProductType::Variable) {
            $product->update(['type' => ProductType::Variable]);
        }

        $code = (string) $row['code'];
        $variantData = [
            'product_id' => $product->id,
            'sku' => $code,
            'name' => $this->buildVariantName($row, $presentFields, $code),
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