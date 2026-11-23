<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Certification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CertificationController extends Controller
{
    public function index()
    {
        return view('admin.certifications.index', [
            'certificates' => Certification::ordered()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate($this->rules(true));

        Certification::create([
            'title' => $request->title,
            'image' => $request->file('image')->store('certifications', 'public'),
            'sort_order' => $request->filled('sort_order')
                ? (int) $request->sort_order
                : (int) Certification::max('sort_order') + 1,
            'status' => $request->boolean('status'),
        ]);

        return response()->json(['message' => 'Certificate added.']);
    }

    public function update(Request $request, Certification $certification)
    {
        $request->validate($this->rules(false));

        $data = [
            'title' => $request->title,
            'status' => $request->boolean('status'),
        ];

        if ($request->filled('sort_order')) {
            $data['sort_order'] = (int) $request->sort_order;
        }

        if ($request->hasFile('image')) {
            $this->deleteImage($certification->image);
            $data['image'] = $request->file('image')->store('certifications', 'public');
        }

        $certification->update($data);

        return response()->json(['message' => 'Certificate updated.']);
    }

    public function destroy(Certification $certification)
    {
        $this->deleteImage($certification->image);
        $certification->delete();

        return response()->json(['message' => 'Certificate deleted.']);
    }

    private function rules(bool $creating): array
    {
        return [
            'title' => 'required|string|max:255',
            'image' => ($creating ? 'required' : 'nullable') . '|image|mimes:jpg,jpeg,png,webp|max:6144',
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'status' => 'nullable|boolean',
        ];
    }

    private function deleteImage(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}