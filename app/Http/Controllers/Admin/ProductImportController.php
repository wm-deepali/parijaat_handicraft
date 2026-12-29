<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Brand, Category, CategoryAttribute, Collection, GiftingOccasion, TaxClass};
use App\Services\ProductImporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use ZipArchive;

class ProductImportController extends Controller
{
    public function index()
    {
        return view('admin.products.import');
    }

    /** Sample row uses real data from this database. */
    public function sample()
    {
        $link = CategoryAttribute::with('attribute.values', 'category')
            ->where('status', 1)
            ->whereHas('category', fn ($q) => $q->whereNull('parent_id'))
            ->first();

        $category = $link?->category ?? Category::whereNull('parent_id')->first();
        $value = $link?->attribute->values->first();

        $row = array_merge(array_fill_keys(ProductImporter::COLUMNS, ''), [
            'name' => 'Sample Product',
            'category' => $category?->name,
            'sku' => 'SKU-001',
            'short_description' => 'Short summary',
            'care_instructions' => 'Wipe with a dry cloth|Avoid harsh chemicals',
            'specifications' => 'Material:Brass|Height:6 in',
            'price_type' => 'single',
            'mrp' => 1000,
            'discount_type' => 'percentage',
            'discount' => 10,
            'stock' => 25,
            'min_qty' => 1,
            'weight' => 750,
            'attributes' => $value ? $link->attribute->name . ':' . $value->value : '',
            'images' => 'SKU-001.jpg|SKU-001-b.jpg',
            'status' => 1,
        ]);

        return $this->csv('products-sample.csv', ProductImporter::COLUMNS, [array_values($row)]);
    }

    public function reference(string $type)
    {
        [$header, $rows] = match ($type) {
            'categories' => [
                ['category', 'sub_category'],
                Category::whereNull('parent_id')->orderBy('name')->get()->flatMap(function ($c) {
                    $subs = Category::where('parent_id', $c->id)->orderBy('name')->pluck('name');

                    return $subs->isEmpty() ? [[$c->name, '']] : $subs->map(fn ($s) => [$c->name, $s]);
                }),
            ],
            'attributes' => [
                ['category', 'attribute', 'values'],
                CategoryAttribute::with('attribute.values', 'category')->where('status', 1)->get()
                    ->map(fn ($l) => [$l->category?->name, $l->attribute->name, $l->attribute->values->pluck('value')->implode(',')]),
            ],
            'brands' => [['brand'], Brand::orderBy('name')->pluck('name')->map(fn ($n) => [$n])],
            'tax-classes' => [['tax_class'], TaxClass::orderBy('name')->pluck('name')->map(fn ($n) => [$n])],
            'occasions' => [['occasion'], GiftingOccasion::where('status', 1)->pluck('title')->map(fn ($n) => [$n])],
            'collections' => [['collection'], Collection::where('status', 1)->pluck('name')->map(fn ($n) => [$n])],
            default => abort(404),
        };

        return $this->csv("{$type}.csv", $header, $rows);
    }

    public function uploadImages(Request $request)
    {
        $request->validate(['zip_file' => 'required|file|mimes:zip|max:102400']);

        $zip = new ZipArchive();

        if ($zip->open($request->file('zip_file')->getRealPath()) !== true) {
            return back()->with('error', 'ZIP file could not be opened.');
        }

        File::ensureDirectoryExists(ProductImporter::imageDir());
        $count = 0;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entry = $zip->getNameIndex($i);
            $name = basename($entry); // ignores folders inside the ZIP, blocks path traversal

            if (str_starts_with($name, '.') || !preg_match('/\.(jpe?g|png|webp)$/i', $name)) {
                continue;
            }

            File::put(ProductImporter::imageDir() . '/' . $name, $zip->getFromIndex($i));
            $count++;
        }

        $zip->close();

        return back()->with('success', "{$count} images uploaded.");
    }

    public function store(Request $request, ProductImporter $importer)
    {
        $request->validate(['file' => 'required|file|mimes:csv,txt|max:5120']);

        set_time_limit(0);

        $result = $importer->import($request->file('file')->getRealPath());

        return back()
            ->with('importResult', $result);
    }

    private function csv(string $filename, array $header, iterable $rows)
    {
        return response()->streamDownload(function () use ($header, $rows) {
            // drop stray blank lines printed by other PHP files, so the file starts clean
            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $header, ',', '"', '');

            foreach ($rows as $row) {
                fputcsv($out, $row, ',', '"', '');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}