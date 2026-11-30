<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Catalog\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories.index', ['categories' => Category::withCount('products')->orderBy('sort_order')->orderBy('name')->paginate(20)]);
    }

    public function create(): View
    {
        return view('admin.categories.form', ['category' => new Category]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = $this->uniqueSlug($data['slug'] ?? '', $data['name']);
        $data['is_active'] = $request->boolean('is_active');
        Category::create($data);

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', compact('category'));
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = $this->uniqueSlug($data['slug'] ?? '', $data['name'], $category);
        $data['is_active'] = $request->boolean('is_active');

        if (! $data['is_active'] && $category->products()->where('status', 'active')->exists()) {
            return back()->withErrors(['is_active' => 'Arsipkan atau pindahkan produk aktif sebelum menonaktifkan kategori ini.'])->withInput();
        }

        $category->update($data);

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->where('status', 'active')->exists()) {
            return back()->withErrors(['category' => 'Arsipkan atau pindahkan produk aktif sebelum menonaktifkan kategori ini.']);
        }

        $category->update(['is_active' => false]);

        return redirect()->route('admin.categories.index')->with('success', 'Kategori dinonaktifkan, data historis tetap tersimpan.');
    }

    private function uniqueSlug(string $slug, string $name, ?Category $category = null): string
    {
        $base = Str::slug($slug !== '' ? $slug : $name);
        $candidate = $base;
        $suffix = 2;
        while (Category::where('slug', $candidate)->when($category, fn ($query) => $query->where('id', '!=', $category->id))->exists()) $candidate = $base.'-'.$suffix++;
        return $candidate;
    }
}
