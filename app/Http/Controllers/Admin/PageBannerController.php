<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PageBanner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PageBannerController extends Controller
{
    public function index()
    {
        $banners = PageBanner::orderBy('id')->get();

        return view('admin.page-banners.index', compact('banners'));
    }

    public function edit(PageBanner $pageBanner)
    {
        return view('admin.page-banners.edit', ['banner' => $pageBanner]);
    }

    public function update(Request $request, PageBanner $pageBanner)
    {
        $data = $request->validate([
            'title' => 'nullable|string|max:150',
            'subtitle' => 'nullable|string|max:255',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'remove_image' => 'nullable|boolean',
        ]);

        $image = $pageBanner->image;

        if ($request->boolean('remove_image')) {
            $this->deleteStored($image);
            $image = null;
        }

        if ($request->hasFile('image')) {
            $this->deleteStored($image);
            $image = $request->file('image')->store('page-banners', 'public');
        }

        $pageBanner->update([
            'title' => $pageBanner->image_only ? null : ($data['title'] ?? null),
            'subtitle' => $pageBanner->image_only ? null : ($data['subtitle'] ?? null),
            'image' => $image,
        ]);

        return redirect()->route('admin.page-banners.index')->with('success', 'Banner updated successfully.');
    }

    /** Only files we uploaded are deleted, never seeded assets/ paths or URLs. */
    private function deleteStored(?string $path): void
    {
        if ($path && !preg_match('#^(https?:|assets/)#i', $path)) {
            Storage::disk('public')->delete($path);
        }
    }
}