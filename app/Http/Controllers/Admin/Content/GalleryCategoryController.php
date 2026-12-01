<?php

namespace App\Http\Controllers\Admin\Content;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Content\GalleryCategoryRequest;
use App\Models\GalleryCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GalleryCategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.content.gallery-categories.index', [
            'categories' => GalleryCategory::query()
                ->withCount('items')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.content.gallery-categories.form', ['category' => new GalleryCategory]);
    }

    public function store(GalleryCategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = $this->uniqueSlug($data['slug'] ?? '', $data['name']);
        $data['is_active'] = $request->boolean('is_active');
        GalleryCategory::create($data);

        return redirect()->route('admin.content.gallery-categories.index')->with('success', 'Kategori galeri berhasil ditambahkan.');
    }

    public function edit(GalleryCategory $gallery_category): View
    {
        return view('admin.content.gallery-categories.form', ['category' => $gallery_category]);
    }

    public function update(GalleryCategoryRequest $request, GalleryCategory $gallery_category): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = $this->uniqueSlug($data['slug'] ?? '', $data['name'], $gallery_category);
        $data['is_active'] = $request->boolean('is_active');

        if (! $data['is_active'] && $gallery_category->items()->where('status', 'published')->exists()) {
            return back()->withErrors(['is_active' => 'Pindahkan atau jadikan draft karya yang terbit sebelum menonaktifkan kategori ini.'])->withInput();
        }

        $gallery_category->update($data);

        return redirect()->route('admin.content.gallery-categories.index')->with('success', 'Kategori galeri berhasil diperbarui.');
    }

    public function destroy(GalleryCategory $gallery_category): RedirectResponse
    {
        if ($gallery_category->items()->where('status', 'published')->exists()) {
            return back()->withErrors(['category' => 'Pindahkan atau jadikan draft karya yang terbit sebelum mengarsipkan kategori ini.']);
        }

        $gallery_category->update(['is_active' => false]);

        return redirect()->route('admin.content.gallery-categories.index')->with('success', 'Kategori galeri dinonaktifkan. Data karya tetap tersimpan.');
    }

    private function uniqueSlug(string $slug, string $name, ?GalleryCategory $category = null): string
    {
        $base = Str::slug($slug !== '' ? $slug : $name) ?: 'kategori';
        $candidate = $base;
        $suffix = 2;

        while (GalleryCategory::query()->where('slug', $candidate)->when($category, fn ($query) => $query->where('id', '!=', $category->getKey()))->exists()) {
            $candidate = $base.'-'.$suffix++;
        }

        return $candidate;
    }
}
