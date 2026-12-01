<?php

namespace App\Http\Controllers\PublicSite\CompanyProfile;

use App\Http\Controllers\Controller;
use App\Models\GalleryCategory;
use App\Models\GalleryItem;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function index(): View
    {
        $galleryCategories = collect();
        $galleryItems = collect();

        try {
            $hasManagedContent = GalleryItem::query()->exists();
            $published = GalleryItem::query()
                ->with(['category', 'photos'])
                ->where('status', 'published')
                ->whereHas('category', fn ($query) => $query->where('is_active', true))
                ->whereHas('photos')
                ->orderBy('sort_order')
                ->orderByDesc('id')
                ->get();

            if ($published->isNotEmpty()) {
                $galleryItems = $published->map(fn (GalleryItem $item) => [
                    'category_slug' => $item->category?->slug ?? '',
                    'title' => $item->title,
                    'description' => $item->description,
                    'photos' => $item->photos->map(fn ($photo) => [
                        'url' => preg_match('~^https?://~i', $photo->path) === 1 ? $photo->path : Storage::disk('public')->url($photo->path),
                        'alt' => $photo->alt_text ?: $item->title,
                    ])->all(),
                ]);
                $galleryCategories = GalleryCategory::query()
                    ->where('is_active', true)
                    ->whereHas('items', fn ($query) => $query->where('status', 'published')->whereHas('photos'))
                    ->orderBy('sort_order')->orderBy('name')->get(['name', 'slug']);
            } elseif ($hasManagedContent) {
                // Drafts and archived albums suppress demo cards; only published admin content is public.
                $galleryItems = collect();
                $galleryCategories = collect();
            }
        } catch (QueryException) {
            // Keep the page usable with an empty state until gallery data is available.
        }

        return view('public.gallery.index', compact('galleryCategories', 'galleryItems'));
    }
}
