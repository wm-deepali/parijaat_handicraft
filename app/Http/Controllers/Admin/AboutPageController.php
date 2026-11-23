<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AboutItem;
use App\Models\AboutSection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AboutPageController extends Controller
{
    public function index(Request $request)
    {
        $page = $request->query('page') === 'certifications' ? 'certifications' : 'about';

        return view('admin.about.index', [
            'page' => $page,
            'definitions' => collect(AboutSection::SECTIONS)
                ->filter(fn($d, $k) => AboutSection::pageOf($k) === $page)
                ->all(),
            'sections' => AboutSection::all()->keyBy('key'),
            'counts' => AboutItem::selectRaw('section, COUNT(*) as total')->groupBy('section')->pluck('total', 'section'),
        ]);
    }

    /* ───────────── Section content ───────────── */

    public function edit(string $key)
    {
        $def = $this->definition($key);
        $section = AboutSection::firstOrNew(['key' => $key]);   // saved only when the form is submitted

        return view('admin.about.edit', compact('key', 'def', 'section'));
    }

    public function update(Request $request, string $key)
    {
        $def = $this->definition($key);

        $rules = ['status' => 'nullable|boolean'];
        foreach ($def['fields'] as $col => $f) {
            $rules[$col] = match ($f[1]) {
                'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
                'textarea' => 'nullable|string|max:5000',
                default => 'nullable|string|max:255',
            };
        }
        $request->validate($rules);

        $section = AboutSection::firstOrNew(['key' => $key]);
        $data = ['status' => $request->boolean('status')];

        foreach ($def['fields'] as $col => $f) {
            if ($f[1] === 'image') {
                if ($request->boolean('remove_' . $col)) {
                    $this->deleteImage($section->{$col});
                    $data[$col] = null;
                }
                if ($request->hasFile($col)) {
                    $this->deleteImage($section->{$col});
                    $data[$col] = $request->file($col)->store('about', 'public');
                }
                continue;
            }

            $data[$col] = $request->input($col);
        }

        $section->fill($data)->save();

        return response()->json(['message' => $def['label'] . ' saved.']);
    }

    /* ───────────── Repeating items ───────────── */

    public function items(string $key)
    {
        $def = $this->definition($key);
        abort_unless(isset($def['items']), 404);

        $items = AboutItem::where('section', $key)->orderBy('sort_order')->orderBy('id')->get();

        return view('admin.about.items', compact('key', 'def', 'items'));
    }

    public function itemStore(Request $request, string $key)
    {
        $def = $this->definition($key);
        abort_unless(isset($def['items']), 404);

        $max = $def['items']['max'] ?? null;
        if ($max && AboutItem::where('section', $key)->count() >= $max) {
            return response()->json(['message' => "This section allows only {$max} items."], 422);
        }

        $request->validate($this->itemRules($def, true));

        $payload = $this->itemPayload($request, $def);
        $payload['section'] = $key;
        $payload['sort_order'] = $request->filled('sort_order')
            ? (int) $request->sort_order
            : (int) AboutItem::where('section', $key)->max('sort_order') + 1;

        AboutItem::create($payload);

        return response()->json(['message' => 'Item added.']);
    }

    public function itemUpdate(Request $request, AboutItem $item)
    {
        $def = $this->definition($item->section);

        $request->validate($this->itemRules($def, false));

        $payload = $this->itemPayload($request, $def, $item);
        if ($request->filled('sort_order')) {
            $payload['sort_order'] = (int) $request->sort_order;
        }

        $item->update($payload);

        return response()->json(['message' => 'Item updated.']);
    }

    public function itemDestroy(AboutItem $item)
    {
        $this->deleteImage($item->image);
        $item->delete();

        return response()->json(['message' => 'Item deleted.']);
    }

    /* ───────────── helpers ───────────── */

    private function definition(string $key): array
    {
        abort_unless(isset(AboutSection::SECTIONS[$key]), 404);

        return AboutSection::SECTIONS[$key];
    }

    private function itemRules(array $def, bool $creating): array
    {
        $rules = [
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'status' => 'nullable|boolean',
        ];

        foreach ($def['items']['fields'] as $col) {
            $rules[$col] = match ($col) {
                'title' => 'required|string|max:255',
                'number' => 'required|numeric|min:0|max:99999999',
                'image' => ($creating ? 'required' : 'nullable') . '|image|mimes:jpg,jpeg,png,webp|max:4096',
                'text' => 'nullable|string|max:2000',
                default => 'nullable|string|max:150',
            };
        }

        return $rules;
    }

    private function itemPayload(Request $request, array $def, ?AboutItem $item = null): array
    {
        $data = ['status' => $request->boolean('status')];

        foreach ($def['items']['fields'] as $col) {
            if ($col === 'image') {
                if ($request->hasFile('image')) {
                    $this->deleteImage($item?->image);
                    $data['image'] = $request->file('image')->store('about', 'public');
                }
                continue;
            }

            $data[$col] = $request->input($col);
        }

        return $data;
    }

    private function deleteImage(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}