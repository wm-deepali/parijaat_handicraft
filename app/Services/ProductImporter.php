<?php

namespace App\Services;

use App\Models\{AttributeValue, Brand, Category, CategoryAttribute, Collection, GiftingOccasion, Product, ProductAddon, ProductAttributeValue, ProductImage, ProductVariant, ProductVariantValue, TaxClass};
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;
use RuntimeException;

class ProductImporter
{
    public const COLUMNS = [
        'name', 'category', 'sub_category', 'brand', 'tax_class', 'slug', 'sku',
        'short_description', 'material_craft', 'size_dimensions', 'care_instructions',
        'shipping_delivery', 'returns_exchange', 'specifications',
        'price_type', 'mrp', 'discount_type', 'discount', 'price_tiers',
        'stock', 'min_qty', 'delivery_time', 'capacity', 'weight', 'length', 'width', 'height',
        'attributes', 'addons', 'images', 'occasions', 'collections',
        'meta_title', 'meta_description', 'status',
    ];

    /** Files written for the current row, removed if the row fails. */
    private array $storedFiles = [];

    public static function imageDir(): string
    {
        return storage_path('app/import-images');
    }

    public function import(string $csvPath): array
    {
        $handle = fopen($csvPath, 'r');
        $line = 0;

        // skip blank lines above the header
        do {
            $header = fgetcsv($handle, null, ',', '"', '') ?: [];
            $line++;
        } while ($header === [null]);

        $header = array_map(fn ($h) => strtolower(trim(str_replace("\xEF\xBB\xBF", '', (string) $h))), $header);

        if (!in_array('name', $header) || !in_array('category', $header)) {
            fclose($handle);
            return ['created' => 0, 'errors' => [['row' => $line, 'name' => '', 'message' => 'The column headings are wrong. Download the sample CSV and keep its first line as it is.']]];
        }

        $created = 0;
        $errors = [];

        while (($data = fgetcsv($handle, null, ',', '"', '')) !== false) {
            $line++;

            if (trim(implode('', $data)) === '') {
                continue;
            }

            $row = array_combine($header, array_slice(array_pad($data, count($header), ''), 0, count($header)));
            $row = array_map(fn ($v) => trim((string) $v), $row);
            $this->storedFiles = [];

            try {
                if (!mb_check_encoding(implode('', $row), 'UTF-8')) {
                    throw new RuntimeException('Save the file as "CSV UTF-8".');
                }

                DB::transaction(fn () => $this->createProduct($row));
                $created++;
            } catch (\Throwable $e) {
                Storage::disk('public')->delete($this->storedFiles);
                $message = $e->getMessage();

                // never show raw SQL or code errors to the admin, log them for the developer
                if ($e instanceof QueryException || !$e instanceof RuntimeException) {
                    report($e);
                    $message = 'This row could not be saved. Check for very long text or unusual values, or contact your developer.';
                }

                $errors[] = ['row' => $line, 'name' => $row['name'] ?? '', 'message' => $message];
            }
        }

        fclose($handle);

        return compact('created', 'errors');
    }

    private function createProduct(array $row): void
    {
        $get = fn (string $key) => $row[$key] ?? '';

        if ($get('name') === '') {
            throw new RuntimeException('name is required.');
        }

        $category = $this->findByName(Category::whereNull('parent_id'), 'name', $get('category'), 'Category')
            ?? throw new RuntimeException('category is required.');

        $sub = $this->findByName(Category::where('parent_id', $category->id), 'name', $get('sub_category'), 'Sub category');
        $brand = $this->findByName(Brand::query(), 'name', $get('brand'), 'Brand');
        $tax = $this->findByName(TaxClass::query(), 'name', $get('tax_class'), 'Tax class');

        $sku = $get('sku') ?: null;

        $duplicate = $sku
            ? Product::where('sku', $sku)->exists()
            : Product::where('category_id', $category->id)->where('name', $get('name'))->exists();

        if ($duplicate) {
            throw new RuntimeException('Product already exists, skipped.');
        }

        // Pricing
        $tiers = strtolower($get('price_type')) === 'range' ? $this->parseTiers($get('price_tiers')) : [];
        $mrp = $this->number($row, 'mrp') ?? 0;
        $discount = $this->number($row, 'discount') ?? 0;
        $discountType = strtolower($get('discount_type')) ?: 'amount';

        if (!in_array($discountType, ['amount', 'percentage'])) {
            throw new RuntimeException('discount_type must be amount or percentage.');
        }

        if (!$tiers && $mrp <= 0) {
            throw new RuntimeException('mrp is required.');
        }

        $price = $tiers
            ? min(array_column($tiers, 'price'))
            : max(0, round($discountType === 'percentage' ? $mrp - ($mrp * $discount / 100) : $mrp - $discount, 2));

        $status = strtolower($get('status'));

        $product = Product::create([
            'category_id' => $category->id,
            'subcategory_id' => $sub?->id,
            'brand_id' => $brand?->id,
            'tax_class_id' => $tax?->id ?? $sub?->tax_class_id ?? $category->tax_class_id,
            'name' => $get('name'),
            'slug' => $this->uniqueSlug($get('slug') ?: $get('name')),
            'sku' => $sku,
            'short_description' => $get('short_description') ?: null,
            'material_craft' => $this->html($get('material_craft')),
            'size_dimensions' => $this->html($get('size_dimensions')),
            'care_instructions' => $this->html($get('care_instructions')),
            'shipping_delivery' => $this->html($get('shipping_delivery')),
            'returns_exchange' => $this->html($get('returns_exchange')),
            'specifications' => $this->parseSpecifications($get('specifications')),
            'price_type' => $tiers ? 'range' : 'single',
            'mrp' => $mrp,
            'discount_type' => $discountType,
            'discount' => $discount,
            'price' => $price,
            'stock' => (int) ($this->number($row, 'stock') ?? 0),
            'min_qty' => max(1, (int) ($this->number($row, 'min_qty') ?? 1)),
            'delivery_time' => $get('delivery_time') ?: null,
            'capacity' => $get('capacity') ?: null,
            'weight' => $this->number($row, 'weight'),
            'length' => $this->number($row, 'length'),
            'width' => $this->number($row, 'width'),
            'height' => $this->number($row, 'height'),
            'meta_title' => $get('meta_title') ?: null,
            'meta_description' => $get('meta_description') ?: null,
            'status' => in_array($status, ['0', 'inactive']) ? 0 : 1,
        ]);

        foreach ($tiers as $tier) {
            $product->priceTiers()->create($tier);
        }

        $this->saveAttributesAndVariants($product, $get('attributes'));
        $this->saveAddons($product, $get('addons'));
        $this->saveImages($product, $this->split($get('images'), '|'));

        $product->occasions()->sync(
            array_map(fn ($n) => $this->findByName(GiftingOccasion::query(), 'title', $n, 'Occasion')->id, $this->split($get('occasions'), '|'))
        );

        $product->collections()->sync(
            array_map(fn ($n) => $this->findByName(Collection::query(), 'name', $n, 'Collection')->id, $this->split($get('collections'), '|'))
        );
    }

    /** Format: Color:Red,Blue|Size:S,M */
    private function saveAttributesAndVariants(Product $product, string $text): void
    {
        if ($text === '') {
            return;
        }

        $categoryAttributes = CategoryAttribute::with('attribute.values')
            ->where('category_id', $product->category_id)
            ->where('status', 1)
            ->orderBy('sort_order')
            ->get();

        $selected = [];

        foreach ($this->split($text, '|') as $part) {
            [$name, $values] = array_pad(explode(':', $part, 2), 2, '');

            $item = $categoryAttributes->first(fn ($c) => $this->same($c->attribute->name, $name))
                ?? throw new RuntimeException("Attribute '{$name}' is not set on this category.");

            foreach ($this->split($values, ',') as $valueName) {
                $value = $item->attribute->values->first(fn (AttributeValue $v) => $this->same($v->value, $valueName))
                    ?? throw new RuntimeException("Value '{$valueName}' not found in {$item->attribute->name}.");

                ProductAttributeValue::firstOrCreate([
                    'product_id' => $product->id,
                    'attribute_id' => $item->attribute_id,
                    'attribute_value_id' => $value->id,
                ]);

                $selected[$item->attribute_id]['config'] = $item;
                $selected[$item->attribute_id]['values'][$value->id] = $value;
            }
        }

        // Same logic as the "Generate Variants" button: one set of combinations per type
        foreach (['price', 'image', 'stock', 'sku'] as $type) {
            $groups = collect($selected)
                ->filter(fn ($g) => $g['config']->used_for_variant && $g['config']->{$type . '_dependent'})
                ->map(fn ($g) => array_values($g['values']))
                ->values();

            if ($groups->isEmpty()) {
                continue;
            }

            $combinations = [[]];

            foreach ($groups as $group) {
                $next = [];
                foreach ($combinations as $combo) {
                    foreach ($group as $value) {
                        $next[] = [...$combo, $value];
                    }
                }
                $combinations = $next;
            }

            foreach ($combinations as $combo) {
                $variant = new ProductVariant();
                $variant->product_id = $product->id;
                $variant->type = $type;
                $variant->is_available = true;

                if ($type === 'price') {
                    $variant->fill($product->only(['mrp', 'discount_type', 'discount', 'price']));
                } elseif ($type === 'stock') {
                    $variant->fill(['stock' => $product->stock]);
                } elseif ($type === 'sku' && $product->sku) {
                    $variant->fill(['sku' => $product->sku . '-' . Str::upper(Str::slug(collect($combo)->pluck('value')->implode('-')))]);
                }

                $variant->save();

                foreach ($combo as $value) {
                    ProductVariantValue::create([
                        'variant_id' => $variant->id,
                        'attribute_id' => $value->attribute_id,
                        'attribute_value_id' => $value->id,
                    ]);
                }
            }
        }
    }

    /** Format: Gift Wrap:Nice box:50|Card::20 */
    private function saveAddons(Product $product, string $text): void
    {
        foreach ($this->split($text, '|') as $part) {
            [$detail, $description, $price] = array_pad(explode(':', $part, 3), 3, '');

            ProductAddon::create([
                'product_id' => $product->id,
                'detail' => trim($detail),
                'description' => trim($description) ?: null,
                'price' => is_numeric(trim($price)) ? trim($price) : 0,
            ]);
        }
    }

    /** First image becomes the default one. */
    private function saveImages(Product $product, array $names): void
    {
        if (!$names) {
            return;
        }

        $available = [];

        if (File::isDirectory(self::imageDir())) {
            foreach (File::files(self::imageDir()) as $file) {
                $available[mb_strtolower($file->getFilename())] = $file->getPathname();
            }
        }

        $manager = ImageManager::usingDriver(Driver::class);

        foreach ($names as $index => $name) {
            $source = $available[mb_strtolower($name)]
                ?? throw new RuntimeException("Image '{$name}' not found. Upload the ZIP first.");

            $uuid = (string) Str::uuid();
            $paths = [];

            // same sizes as ProductController::compressAndStore
            foreach (['image' => [1200, ''], 'thumb' => [400, '_thumb']] as $column => [$width, $suffix]) {
                $image = $manager->decode($source);

                if ($image->width() > $width) {
                    $image->scale(width: $width);
                }

                $paths[$column] = "products/{$uuid}{$suffix}.webp";
                Storage::disk('public')->put($paths[$column], (string) $image->encodeUsingFormat(Format::WEBP, quality: 80));
                $this->storedFiles[] = $paths[$column];
            }

            ProductImage::create($paths + ['product_id' => $product->id, 'is_default' => $index === 0 ? 1 : 0]);
        }
    }

    /** Format: 1-10:200|11-50:190|51-:180 */
    private function parseTiers(string $text): array
    {
        $tiers = [];

        foreach ($this->split($text, '|') as $part) {
            if (!preg_match('/^(\d+)\s*-\s*(\d*)\s*:\s*(\d+(\.\d+)?)$/', $part, $m) || (int) $m[1] < 1) {
                throw new RuntimeException("Wrong price tier '{$part}'.");
            }

            $tiers[] = ['min_qty' => (int) $m[1], 'max_qty' => $m[2] === '' ? null : (int) $m[2], 'price' => (float) $m[3]];
        }

        if (!$tiers) {
            throw new RuntimeException('price_tiers is required when price_type is range.');
        }

        usort($tiers, fn ($a, $b) => $a['min_qty'] <=> $b['min_qty']);

        foreach ($tiers as $i => $t) {
            $previous = $tiers[$i - 1] ?? null;

            if (($t['max_qty'] !== null && $t['max_qty'] < $t['min_qty'])
                || ($previous && ($previous['max_qty'] === null || $t['min_qty'] <= $previous['max_qty']))) {
                throw new RuntimeException('Price tier ranges are invalid or overlapping.');
            }
        }

        return $tiers;
    }

    /** Format: Material:Brass|Height:6 in */
    private function parseSpecifications(string $text): array
    {
        $rows = [];

        foreach ($this->split($text, '|') as $part) {
            [$label, $value] = array_map('trim', array_pad(explode(':', $part, 2), 2, ''));

            if ($label !== '' && $value !== '') {
                $rows[] = compact('label', 'value');
            }
        }

        return $rows;
    }

    /** Plain text: "|" separated points become a list. HTML is kept as is. */
    private function html(string $text): ?string
    {
        if ($text === '' || str_starts_with($text, '<')) {
            return $text ?: null;
        }

        $points = array_map('e', $this->split($text, '|'));

        return count($points) > 1
            ? '<ul><li>' . implode('</li><li>', $points) . '</li></ul>'
            : '<p>' . ($points[0] ?? '') . '</p>';
    }

    private function number(array $row, string $key): ?float
    {
        $value = str_replace(',', '', $row[$key] ?? '');

        if ($value === '') {
            return null;
        }

        if (!is_numeric($value) || $value < 0) {
            throw new RuntimeException("{$key} must be a positive number.");
        }

        return (float) $value;
    }

    private function findByName($query, string $column, string $name, string $label)
    {
        if ($name === '') {
            return null;
        }

        return $query->where($column, $name)->first()
            ?? throw new RuntimeException("{$label} '{$name}' not found.");
    }

    private function split(string $text, string $separator): array
    {
        return array_values(array_filter(array_map('trim', explode($separator, $text)), fn ($v) => $v !== ''));
    }

    private function same(string $a, string $b): bool
    {
        return mb_strtolower(trim($a)) === mb_strtolower(trim($b));
    }

    private function uniqueSlug(string $source): string
    {
        $base = Str::slug($source) ?: 'product';
        $slug = $base;

        for ($i = 1; Product::withTrashed()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}