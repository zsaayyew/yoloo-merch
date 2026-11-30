<?php

namespace App\Http\Controllers\Admin\Content;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Content\GalleryItemRequest;
use App\Models\GalleryCategory;
use App\Models\GalleryItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use RuntimeException;
use Throwable;

class GalleryItemController extends Controller
{
    public function index(): View
    {
        return view('admin.content.gallery.index', [
            'galleryItems' => GalleryItem::with(['category', 'photos'])->orderBy('sort_order')->orderByDesc('id')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.content.gallery.form', ['galleryItem' => new GalleryItem, 'categories' => GalleryCategory::where('is_active', true)->orderBy('sort_order')->get()]);
    }

    public function store(GalleryItemRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $storedPaths = [];
        try {
            $item = DB::transaction(function () use ($request, $data, &$storedPaths) {
                $item = GalleryItem::create($this->itemData($data));
                $storedPaths = $this->storePhotos($request, $item);

                return $item;
            });
        } catch (Throwable $exception) {
            foreach ($storedPaths as $path) Storage::disk('public')->delete($path);
            throw $exception;
        }

        return redirect()->route('admin.content.gallery.edit', $item)->with('success', 'Karya galeri berhasil disimpan.');
    }

    public function edit(GalleryItem $gallery): View
    {
        return view('admin.content.gallery.form', [
            'galleryItem' => $gallery->load('photos'),
            'categories' => GalleryCategory::where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function update(GalleryItemRequest $request, GalleryItem $gallery): RedirectResponse
    {
        $data = $request->validated();
        $addedPaths = [];
        try {
            $removedPaths = DB::transaction(function () use ($request, $data, $gallery, &$addedPaths) {
                $gallery->update($this->itemData($data, $gallery));
                $paths = [];
                foreach ($request->input('remove_photos', []) as $photoId) {
                    $photo = $gallery->photos()->find($photoId);
                    if ($photo) {
                        $paths[] = $photo->path;
                        $photo->delete();
                    }
                }
                $addedPaths = $this->storePhotos($request, $gallery);

                return $paths;
            });
        } catch (Throwable $exception) {
            foreach ($addedPaths as $path) Storage::disk('public')->delete($path);
            throw $exception;
        }
        foreach ($removedPaths as $path) Storage::disk('public')->delete($path);

        return back()->with('success', 'Karya galeri berhasil diperbarui.');
    }

    public function destroy(GalleryItem $gallery): RedirectResponse
    {
        $paths = $gallery->photos->pluck('path');
        $gallery->delete();
        foreach ($paths as $path) Storage::disk('public')->delete($path);

        return redirect()->route('admin.content.gallery.index')->with('success', 'Karya galeri berhasil dihapus.');
    }

    private function itemData(array $data, ?GalleryItem $item = null): array
    {
        $slug = $data['slug'] ?? '';
        if ($slug === '') $slug = Str::slug($data['title']);
        $baseSlug = $slug;
        $suffix = 2;
        while (GalleryItem::where('slug', $slug)->when($item, fn ($query) => $query->where('id', '!=', $item->getKey()))->exists()) $slug = $baseSlug.'-'.$suffix++;

        return [
            'gallery_category_id' => $data['gallery_category_id'] ?? null,
            'title' => $data['title'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'status' => $data['status'],
            'sort_order' => $data['sort_order'] ?? 0,
        ];
    }

    private function storePhotos(GalleryItemRequest $request, GalleryItem $item): array
    {
        $storedPaths = [];
        try {
            foreach ($request->file('photos', []) as $index => $file) {
                $path = $file->store('gallery', 'public');
                if (! $path) throw new RuntimeException('Foto galeri gagal disimpan.');
                $storedPaths[] = $path;
                $item->photos()->create([
                    'path' => $path,
                    'alt_text' => $request->input("photo_alt.{$index}") ?: $item->title,
                    'sort_order' => (int) $item->photos()->max('sort_order') + 1,
                ]);
            }
        } catch (Throwable $exception) {
            foreach ($storedPaths as $path) Storage::disk('public')->delete($path);
            throw $exception;
        }

        return $storedPaths;
    }
}
