<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Catalog\ProductRequest;
use App\Models\Category;
use App\Models\OptionGroup;
use App\Models\OptionValue;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class ProductController extends Controller
{
    public function index(): View
    {
        return view('admin.products.index', ['products' => Product::with('category')->withCount('images')->orderByRaw("CASE WHEN status = 'active' THEN 0 WHEN status = 'draft' THEN 1 ELSE 2 END")->orderBy('name')->paginate(20)]);
    }

    public function create(): View
    {
        return view('admin.products.form', ['product' => new Product, 'categories' => Category::where('is_active', true)->orderBy('name')->get(), 'optionGroups' => collect()]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $storedPaths = [];
        try {
            $product = DB::transaction(function () use ($request, $data, &$storedPaths) {
                $product = Product::create($this->productData($data));
                $this->syncOptions($product, $data['option_groups'] ?? []);
                $storedPaths = $this->storeImages($request, $product);

                return $product;
            });
        } catch (Throwable $exception) {
            foreach ($storedPaths as $path) Storage::disk('public')->delete($path);
            throw $exception;
        }

        return redirect()->route('admin.products.edit', $product)->with('success', 'Produk berhasil disimpan.');
    }

    public function edit(Product $product): View
    {
        $product->load(['images', 'optionGroups.values']);
        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::where('is_active', true)->orWhereKey($product->category_id)->orderBy('name')->get(),
            'optionGroups' => $product->optionGroups,
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $data = $request->validated();
        $addedImagePaths = [];
        try {
            $removedImagePaths = DB::transaction(function () use ($request, $data, $product, &$addedImagePaths) {
                $product->update($this->productData($data, $product));
                if (array_key_exists('option_groups', $data)) $this->syncOptions($product, $data['option_groups']);
                $removedPaths = [];
                foreach ($request->input('remove_images', []) as $id) {
                    $image = $product->images()->find($id);
                    if ($image) {
                        $removedPaths[] = $image->path;
                        $image->delete();
                    }
                }
                $addedImagePaths = $this->storeImages($request, $product);
                $primaryId = $request->filled('primary_existing_image') ? $request->integer('primary_existing_image') : null;
                if ($primaryId && $product->images()->whereKey($primaryId)->exists()) {
                    $product->images()->update(['is_primary' => false]);
                    $product->images()->whereKey($primaryId)->update(['is_primary' => true]);
                }

                if (! $product->images()->where('is_primary', true)->exists()) {
                    $firstImage = $product->images()->orderBy('sort_order')->orderBy('id')->first();
                    $firstImage?->update(['is_primary' => true]);
                }

                return $removedPaths;
            });
        } catch (Throwable $exception) {
            foreach ($addedImagePaths as $path) Storage::disk('public')->delete($path);
            throw $exception;
        }
        foreach ($removedImagePaths as $path) Storage::disk('public')->delete($path);

        return back()->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->update(['status' => 'archived']);
        return redirect()->route('admin.products.index')->with('success', 'Produk diarsipkan dan tetap tersimpan untuk histori transaksi.');
    }

    private function productData(array $data, ?Product $product = null): array
    {
        $slug = $data['slug'] ?? '';
        $slug = $slug !== '' ? Str::slug($slug) : Str::slug($data['name']);
        $base = $slug;
        $suffix = 2;
        while (Product::where('slug', $slug)->when($product, fn ($q) => $q->where('id', '!=', $product->id))->exists()) $slug = $base.'-'.$suffix++;
        $specifications = collect($data['specifications'] ?? [])->filter(fn ($value) => filled($value))->all();
        return [
            'category_id' => $data['category_id'], 'name' => $data['name'], 'slug' => $slug,
            'description' => $data['description'] ?? null, 'specifications' => $specifications ?: null,
            'price_model' => $data['price_model'], 'status' => $data['status'],
            'allows_direct_purchase' => $data['price_model'] === 'quotation' ? false : (bool) ($data['allows_direct_purchase'] ?? false),
        ];
    }

    private function syncOptions(Product $product, array $groups): void
    {
        $keepGroupIds = [];
        foreach ($groups as $index => $data) {
            $name = trim($data['name'] ?? '');
            if ($name === '') continue;
            $group = OptionGroup::firstOrNew(['product_id' => $product->id, 'name' => $name]);
            $group->is_required = (bool) ($data['required'] ?? false);
            $group->sort_order = $index;
            $group->save();
            $keepGroupIds[] = $group->id;
            $labels = collect(preg_split('/\r?\n|\|/', $data['values'] ?? ''))->map(fn ($v) => trim($v))->filter()->unique()->values();
            foreach ($labels as $valueIndex => $label) {
                OptionValue::updateOrCreate(['option_group_id' => $group->id, 'label' => $label], ['is_active' => true, 'sort_order' => $valueIndex]);
            }
            $group->values()->whereNotIn('label', $labels->all())->update(['is_active' => false]);
        }
        $staleGroups = $product->optionGroups();
        if ($keepGroupIds !== []) $staleGroups->whereNotIn('id', $keepGroupIds);
        $staleGroups->get()->each(fn ($group) => $group->values()->update(['is_active' => false]));
    }

    private function storeImages(ProductRequest $request, Product $product): array
    {
        $files = $request->file('images', []);
        $storedPaths = [];
        try {
            foreach ($files as $index => $file) {
                $path = $file->store('products', 'public');
                if (! $path) throw new RuntimeException('Foto produk gagal disimpan.');
                $storedPaths[] = $path;
                $product->images()->create([
                    'path' => $path,
                    'alt_text' => $request->input("image_alt.{$index}") ?: $product->name,
                    'is_primary' => $product->images()->where('is_primary', true)->doesntExist(),
                    'sort_order' => (int) $product->images()->max('sort_order') + 1,
                ]);
            }
        } catch (Throwable $exception) {
            foreach ($storedPaths as $path) Storage::disk('public')->delete($path);
            throw $exception;
        }

        return $storedPaths;
    }
}
