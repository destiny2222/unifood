<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class B2CProductImportService
{
    /**
     * Import or update B2C products from a CSV file.
     *
     * @param string $filePath Absolute path to the CSV file
     * @param array $options [
     *     'default_stock' => int (default: 100),
     *     'update_stock' => bool (default: true),
     *     'default_category_id' => ?int (default: null),
     *     'fuzzy_threshold' => float (default: 93.0),
     *     'dry_run' => bool (default: false),
     * ]
     * @return array
     */
    public function import(string $filePath, array $options = []): array
    {
        if (!file_exists($filePath) || !is_readable($filePath)) {
            throw new \InvalidArgumentException("CSV file not found or not readable: {$filePath}");
        }

        $handle = fopen($filePath, 'r');
        if (!$handle) {
            throw new \RuntimeException("Could not open CSV file: {$filePath}");
        }

        // Strip UTF-8 BOM if present
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        $header = fgetcsv($handle, 0, ',', '"', '');
        if (!$header) {
            fclose($handle);
            throw new \RuntimeException("The CSV file is empty or missing a header row.");
        }

        $columns = $this->mapColumns($header);

        if (!$this->hasColumn($columns, ['name', 'title', 'productname', 'product', 'itemname'])) {
            fclose($handle);
            throw new \RuntimeException("The CSV file must contain a 'Name' or 'Title' column.");
        }

        $defaultStock = isset($options['default_stock']) ? max(0, (int) $options['default_stock']) : 100;
        $updateStock = $options['update_stock'] ?? true;
        $defaultCategoryId = $options['default_category_id'] ?? null;
        $fuzzyThreshold = isset($options['fuzzy_threshold']) ? max(0, min(100, (float) $options['fuzzy_threshold'])) : 93.0;
        $dryRun = (bool) ($options['dry_run'] ?? false);

        /** @var Collection<int, Product> $allProducts */
        $allProducts = Product::all();

        $byStockNumber = [];
        $byBarcode = [];
        $bySlug = [];
        $byTitle = [];

        // Sort so that B2C products take precedence in the lookup index
        $sortedProducts = $allProducts->sortBy(fn (Product $p) => $p->is_b2b ? 1 : 0);

        foreach ($sortedProducts as $product) {
            $this->indexProduct($product, $byStockNumber, $byBarcode, $bySlug, $byTitle);
        }

        $fuzzyCandidates = $this->buildFuzzyCandidates($sortedProducts);

        $stats = [
            'rows' => 0,
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'categories_created' => 0,
            'errors' => [],
        ];

        DB::beginTransaction();

        try {
            while (($data = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                if ($this->isEmptyRow($data)) {
                    continue;
                }

                $stats['rows']++;
                $row = $this->readRow($data, $columns);

                $name = $this->cleanValue($this->getColumnValue($row, ['name', 'title', 'productname', 'product', 'itemname']));
                if (!$this->isValidProductName($name)) {
                    $stats['skipped']++;
                    continue;
                }

                $rawPrice = $this->getColumnValue($row, ['price', 'salepriceinctax', 'saleprice', 'priceinctax', 'unitprice', 'amount']);
                $price = $this->toDecimal($rawPrice);

                $rawStock = $this->getColumnValue($row, ['stock', 'quantity', 'qty', 'availability', 'instock', 'stockquantity', 'numberinstock', 'count']);
                $hasExplicitStock = ($rawStock !== null && $rawStock !== '' && is_numeric($this->toDecimal($rawStock)));
                $rowStock = $hasExplicitStock ? max(0, (int) $this->toDecimal($rawStock)) : $defaultStock;

                $stockNumber = $this->cleanValue($this->getColumnValue($row, ['productid', 'stocknumber', 'itemcode', 'sku', 'code']) ?? '');
                $barcodes = $this->parseBarcodes($this->getColumnValue($row, ['barcode', 'barcodes', 'upc', 'ean']) ?? '');
                $firstBarcode = $barcodes[0] ?? null;

                $description = $this->cleanValue($this->getColumnValue($row, ['description', 'desc', 'details']) ?? '');
                $categoryName = $this->cleanValue($this->getColumnValue($row, ['category', 'categoryname', 'cat']) ?? '');

                $product = $this->findExistingProduct(
                    $stockNumber,
                    $firstBarcode,
                    $name,
                    $byStockNumber,
                    $byBarcode,
                    $bySlug,
                    $byTitle,
                    $fuzzyCandidates,
                    $fuzzyThreshold
                );

                if ($product) {
                    // Product exists -> Ensure it's marked for B2C, update price, stock (availability), and other attributes
                    $product->is_b2b = 0;

                    if ($price !== null && $price >= 0) {
                        $product->price = $price;
                    }

                    if ($updateStock || $hasExplicitStock) {
                        $product->availability = (string) $rowStock;
                    }

                    if ($stockNumber !== '' && ((string) $product->stock_number === '' || (string) $product->stock_number === $stockNumber)) {
                        $product->stock_number = $stockNumber;
                    }

                    if ($barcodes) {
                        $existingBarcodes = $this->parseBarcodes($product->barcode ?? '');
                        $mergedBarcodes = array_values(array_unique(array_merge($existingBarcodes, $barcodes)));
                        $product->barcode = implode(',', $mergedBarcodes);
                    }

                    if ($categoryName !== '') {
                        $resolvedCatId = $this->resolveCategoryId($categoryName, $dryRun, $stats);
                        if ($resolvedCatId) {
                            $product->category_id = $resolvedCatId;
                        }
                    }

                    if ((string) $product->description === '' && $description !== '') {
                        $product->description = $description;
                    }

                    // Populate optional B2C attributes if present in CSV
                    $this->fillOptionalAttributes($product, $row);

                    if (!$dryRun) {
                        $product->saveQuietly();
                    }

                    $this->indexProduct($product, $byStockNumber, $byBarcode, $bySlug, $byTitle);
                    $fuzzyCandidates = $this->appendFuzzyCandidate($fuzzyCandidates, $product);
                    $stats['updated']++;
                } else {
                    // Product does NOT exist -> Create it
                    if ($price === null || $price < 0) {
                        $stats['skipped']++;
                        continue;
                    }

                    $categoryId = $this->resolveCategoryForCreate($categoryName, $defaultCategoryId, $dryRun, $stats);

                    $attributes = [
                        'title' => $name,
                        'slug' => $this->generateUniqueSlug($name),
                        'description' => $description !== '' ? $description : $name,
                        'price' => $price,
                        'discount' => 0,
                        'availability' => (string) $rowStock,
                        'category_id' => $categoryId,
                        'status' => 1,
                        'is_b2b' => 0,
                        'minimum_order_quantity' => 1,
                        'stock_number' => $stockNumber !== '' ? $stockNumber : null,
                        'barcode' => $barcodes ? implode(',', $barcodes) : null,
                    ];

                    $this->fillOptionalCreateAttributes($attributes, $row);

                    if (!$dryRun) {
                        $newProduct = Product::create($attributes);
                        $this->indexProduct($newProduct, $byStockNumber, $byBarcode, $bySlug, $byTitle);
                        $fuzzyCandidates = $this->appendFuzzyCandidate($fuzzyCandidates, $newProduct);
                    }

                    $stats['created']++;
                }
            }

            if ($dryRun) {
                DB::rollBack();
            } else {
                DB::commit();
            }
        } catch (Throwable $e) {
            DB::rollBack();
            $stats['errors'][] = $e->getMessage();
            Log::error('B2C Product Import failed: ' . $e->getMessage(), [
                'file' => $filePath,
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        } finally {
            fclose($handle);
        }

        return $stats;
    }

    /**
     * Map CSV header row to lowercase stripped keys.
     */
    private function mapColumns(array $header): array
    {
        $columns = [];
        foreach ($header as $position => $column) {
            $key = Str::of((string) $column)
                ->replace("\xEF\xBB\xBF", '')
                ->lower()
                ->replaceMatches('/[^a-z0-9]+/', '')
                ->toString();

            if ($key !== '') {
                $columns[$key] = $position;
            }
        }
        return $columns;
    }

    private function hasColumn(array $columns, array $aliases): bool
    {
        foreach ($aliases as $alias) {
            if (isset($columns[$alias])) {
                return true;
            }
        }
        return false;
    }

    private function readRow(array $data, array $columns): array
    {
        $row = [];
        foreach ($columns as $key => $position) {
            $row[$key] = $this->cleanValue($data[$position] ?? null);
        }
        return $row;
    }

    private function getColumnValue(array $row, array $aliases): ?string
    {
        foreach ($aliases as $alias) {
            if (isset($row[$alias]) && $row[$alias] !== '') {
                return $row[$alias];
            }
        }
        return null;
    }

    private function isEmptyRow(array $data): bool
    {
        foreach ($data as $value) {
            if ($this->cleanValue($value) !== '') {
                return false;
            }
        }
        return true;
    }

    private function cleanValue(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        $value = str_replace(["\xC2\xA0", "\xE2\x80\xAF"], ' ', (string) $value);
        $value = preg_replace('/^\xEF\xBB\xBF/', '', $value);
        return trim($value);
    }

    private function isValidProductName(string $name): bool
    {
        if ($name === '' || in_array($name, ['<', '.', '-', '--'], true)) {
            return false;
        }
        return (bool) preg_match('/[a-z0-9]/i', $name);
    }

    private function toDecimal(?string $value): ?float
    {
        $value = $this->cleanValue($value);
        if ($value === '') {
            return null;
        }
        $value = str_replace([',', '€', '£', '$', ' '], '', $value);
        return is_numeric($value) ? (float) $value : null;
    }

    private function parseBarcodes(?string $value): array
    {
        $value = $this->cleanValue($value);
        if ($value === '') {
            return [];
        }
        $barcodes = array_map(fn (string $b) => $this->cleanValue($b), explode(',', $value));
        $barcodes = array_filter($barcodes, fn (string $b) => $b !== '');
        return array_values(array_unique($barcodes));
    }

    private function normalizeTitle(?string $title): string
    {
        $title = Str::ascii((string) $title);
        $title = str_replace('&', ' and ', $title);
        $title = preg_replace('/[^a-z0-9]+/', ' ', strtolower($title));
        return trim(preg_replace('/\s+/', ' ', (string) $title));
    }

    private function resolveCategoryForCreate(string $categoryName, ?int $defaultCategoryId, bool $dryRun, array &$stats): int
    {
        if ($categoryName !== '') {
            $catId = $this->resolveCategoryId($categoryName, $dryRun, $stats);
            if ($catId) {
                return $catId;
            }
        }

        if ($defaultCategoryId && Category::where('id', $defaultCategoryId)->exists()) {
            return $defaultCategoryId;
        }

        return $this->resolveCategoryId('Uncategorized', $dryRun, $stats) ?: 1;
    }

    private function resolveCategoryId(string $categoryName, bool $dryRun, array &$stats): ?int
    {
        $categoryName = $this->cleanValue($categoryName) ?: 'Uncategorized';
        $slug = Str::slug($categoryName) ?: 'uncategorized';

        $category = Category::where('slug', $slug)->first();
        if ($category) {
            return $category->id;
        }

        if ($dryRun) {
            return null;
        }

        $category = Category::create([
            'title' => $categoryName,
            'slug' => $slug,
        ]);

        $stats['categories_created']++;
        return $category->id;
    }

    private function findExistingProduct(
        string $stockNumber,
        ?string $barcode,
        string $name,
        array $byStockNumber,
        array $byBarcode,
        array $bySlug,
        array $byTitle,
        array $fuzzyCandidates,
        float $fuzzyThreshold
    ): ?Product {
        if ($stockNumber !== '' && isset($byStockNumber[$stockNumber])) {
            return $byStockNumber[$stockNumber];
        }

        if ($barcode && isset($byBarcode[$barcode])) {
            $barcodeCandidate = $byBarcode[$barcode];
            if ((string) $barcodeCandidate->stock_number === '' || (string) $barcodeCandidate->stock_number === $stockNumber) {
                return $barcodeCandidate;
            }
        }

        $slug = Str::slug($name);
        $candidate = $bySlug[$slug] ?? $byTitle[$this->normalizeTitle($name)] ?? null;

        if ($candidate && ((string) $candidate->stock_number === '' || (string) $candidate->stock_number === $stockNumber)) {
            return $candidate;
        }

        if ($fuzzyThreshold > 0) {
            return $this->findFuzzyProduct($name, $stockNumber, $fuzzyCandidates, $fuzzyThreshold);
        }

        return null;
    }

    private function buildFuzzyCandidates(Collection $products): array
    {
        return $products->map(fn (Product $p) => [
            'product' => $p,
            'normalized' => $this->normalizeTitle($p->title),
            'size' => $this->sizeSignature($p->title),
        ])->all();
    }

    private function appendFuzzyCandidate(array $candidates, Product $product): array
    {
        $candidates[] = [
            'product' => $product,
            'normalized' => $this->normalizeTitle($product->title),
            'size' => $this->sizeSignature($product->title),
        ];
        return $candidates;
    }

    private function findFuzzyProduct(
        string $name,
        string $stockNumber,
        array $candidates,
        float $threshold
    ): ?Product {
        $normalizedName = $this->normalizeTitle($name);
        $size = $this->sizeSignature($name);

        $bestProduct = null;
        $bestScore = 0.0;

        foreach ($candidates as $candidate) {
            /** @var Product $product */
            $product = $candidate['product'];

            if ((string) $product->stock_number !== '' && (string) $product->stock_number !== $stockNumber) {
                continue;
            }

            if ($candidate['size'] !== $size) {
                continue;
            }

            similar_text($normalizedName, $candidate['normalized'], $percent);

            if ($percent > $bestScore) {
                $bestScore = $percent;
                $bestProduct = $product;
            }
        }

        return $bestScore >= $threshold ? $bestProduct : null;
    }

    private function sizeSignature(?string $title): array
    {
        $title = $this->normalizeTitle($title);
        $sizes = [];

        if (preg_match_all('/(\d+(?:\.\d+)?)\s*(kg|kgs|g|gram|grams|l|ltr|litre|litres|ml|k)\b/', $title, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $value = (float) $match[1];
                $unit = match ($match[2]) {
                    'k', 'kgs' => 'kg',
                    'gram', 'grams' => 'g',
                    'ltr', 'litre', 'litres' => 'l',
                    default => $match[2],
                };
                $sizes[] = $value . $unit;
            }
        }

        if (preg_match_all('/(?:pack|pk|box|crate)\s*(?:of)?\s*(\d+)/', $title, $matches)) {
            foreach ($matches[1] as $count) {
                $sizes[] = $count . 'pack';
            }
        }

        if (preg_match_all('/(\d+)\s*(?:pcs|pieces|can|cans)\b/', $title, $matches)) {
            foreach ($matches[1] as $count) {
                $sizes[] = $count . 'pack';
            }
        }

        if (empty($sizes) && preg_match('/\b(\d+)\s*$/', $title, $match)) {
            $sizes[] = $match[1] . 'pack';
        }

        $sizes = array_values(array_unique($sizes));
        sort($sizes);
        return $sizes;
    }

    private function indexProduct(
        Product $product,
        array &$byStockNumber,
        array &$byBarcode,
        array &$bySlug,
        array &$byTitle
    ): void {
        $isB2c = !$product->is_b2b;

        if ((string) $product->stock_number !== '') {
            $key = (string) $product->stock_number;
            if (!isset($byStockNumber[$key]) || $isB2c) {
                $byStockNumber[$key] = $product;
            }
        }

        foreach ($this->parseBarcodes($product->barcode ?? '') as $barcode) {
            if (!isset($byBarcode[$barcode]) || $isB2c) {
                $byBarcode[$barcode] = $product;
            }
        }

        if ((string) $product->slug !== '') {
            $key = (string) $product->slug;
            if (!isset($bySlug[$key]) || $isB2c) {
                $bySlug[$key] = $product;
            }
        }

        $normalizedTitle = $this->normalizeTitle($product->title);
        if ($normalizedTitle !== '') {
            if (!isset($byTitle[$normalizedTitle]) || $isB2c) {
                $byTitle[$normalizedTitle] = $product;
            }
        }
    }

    private function fillOptionalAttributes(Product $product, array $row): void
    {
        $this->setProductAttrIfPresent($product, 'cost_price', $this->toDecimal($row['costprice'] ?? null));
        $this->setProductAttrIfPresent($product, 'tax_rate', $this->cleanValue($row['taxrate'] ?? ''));
        $this->setProductAttrIfPresent($product, 'cost_inc_tax', $this->toDecimal($row['costinctax'] ?? null));
        $this->setProductAttrIfPresent($product, 'margin_percent', $this->toDecimal($row['marginperc'] ?? null));
        $this->setProductAttrIfPresent($product, 'rr_price', $this->toDecimal($row['rrprice'] ?? null));
        $this->setProductAttrIfPresent($product, 'bottle_deposit_item_name', $this->cleanValue($row['bottledeposititemname'] ?? ''));
        $this->setProductAttrIfPresent($product, 'product_type', $this->cleanValue($row['producttype'] ?? ''));
        $this->setProductAttrIfPresent($product, 'size', $this->cleanValue($row['size'] ?? ''));
        $this->setProductAttrIfPresent($product, 'colour', $this->cleanValue($row['colour'] ?? ''));
        $this->setProductAttrIfPresent($product, 'tare_weight', $this->toDecimal($row['tareweight'] ?? null));
        $this->setProductAttrIfPresent($product, 'age_restriction', $this->cleanValue($row['agerestriction'] ?? ''));

        if (isset($row['isvariableprice'])) {
            $product->is_variable_price = $this->toBoolean($row['isvariableprice']);
        }
        if (isset($row['taxexempteligible'])) {
            $product->tax_exempt_eligible = $this->toBoolean($row['taxexempteligible']);
        }
    }

    private function fillOptionalCreateAttributes(array &$attributes, array $row): void
    {
        $attributes['cost_price'] = $this->toDecimal($row['costprice'] ?? null);
        $attributes['tax_rate'] = $this->cleanValue($row['taxrate'] ?? '') ?: null;
        $attributes['cost_inc_tax'] = $this->toDecimal($row['costinctax'] ?? null);
        $attributes['margin_percent'] = $this->toDecimal($row['marginperc'] ?? null);
        $attributes['rr_price'] = $this->toDecimal($row['rrprice'] ?? null);
        $attributes['bottle_deposit_item_name'] = $this->cleanValue($row['bottledeposititemname'] ?? '') ?: null;
        $attributes['product_type'] = $this->cleanValue($row['producttype'] ?? '') ?: null;
        $attributes['size'] = $this->cleanValue($row['size'] ?? '') ?: null;
        $attributes['colour'] = $this->cleanValue($row['colour'] ?? '') ?: null;
        $attributes['tare_weight'] = $this->toDecimal($row['tareweight'] ?? null);
        $attributes['age_restriction'] = $this->cleanValue($row['agerestriction'] ?? '') ?: null;
        $attributes['is_variable_price'] = $this->toBoolean($row['isvariableprice'] ?? '');
        $attributes['tax_exempt_eligible'] = $this->toBoolean($row['taxexempteligible'] ?? '');
    }

    private function setProductAttrIfPresent(Product $product, string $attr, mixed $val): void
    {
        if ($val !== null && $val !== '') {
            $product->{$attr} = $val;
        }
    }

    private function toBoolean(string $value): bool
    {
        $value = strtolower($this->cleanValue($value));
        return in_array($value, ['1', 'true', 'yes', 'y', 'on'], true);
    }

    private function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;
        $suffix = 2;

        while (Product::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $suffix++;
        }

        return $slug;
    }
}
