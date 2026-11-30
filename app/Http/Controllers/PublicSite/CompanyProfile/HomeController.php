<?php

namespace App\Http\Controllers\PublicSite\CompanyProfile;

use App\Http\Controllers\Controller;
use App\Models\Collaboration;
use App\Models\GalleryItem;
use App\Models\SiteSetting;
use App\Models\Testimonial;
use App\Services\Catalog\CatalogData;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(CatalogData $catalog): View
    {
        $products = new Collection;
        $images = new Collection;
        $pricing = new Collection;
        $collaborations = new Collection;
        $galleryPreview = new Collection;
        $testimonialPreview = new Collection;
        $siteSettings = [];

        try {
            // CAT's public query applies active product and active category rules.
            $products = $catalog->products()->orderBy('name')->orderBy('id')->limit(4)->get();
            $images = $catalog->images($products)->map(fn (Collection $productImages) => $productImages->first());
            $pricing = $catalog->pricing($products);
        } catch (QueryException $exception) {
            // Keep the homepage usable before local CAT migrations/data are available.
            report($exception);
        }

        try {
            $siteSettings = SiteSetting::publicValues();
        } catch (QueryException $exception) {
            report($exception);
        }

        try {
            $galleryPreview = GalleryItem::query()
                ->with(['category', 'photos'])
                ->where('status', 'published')
                ->whereHas('category', fn ($query) => $query->where('is_active', true))
                ->whereHas('photos')
                ->orderBy('sort_order')
                ->orderByDesc('id')
                ->limit(3)
                ->get()
                ->map(fn (GalleryItem $item) => [
                    'title' => $item->title,
                    'category_name' => $item->category?->name,
                    'photos' => $item->photos->map(fn ($photo) => [
                        'url' => preg_match('~^https?://~i', $photo->path) === 1 ? $photo->path : Storage::disk('public')->url($photo->path),
                        'alt' => $photo->alt_text ?: $item->title,
                    ])->all(),
                ]);
        } catch (QueryException $exception) {
            report($exception);
        }

        try {
            $testimonialPreview = Testimonial::query()
                ->where('status', 'published')
                ->whereNotNull('consent_reference')
                ->whereNotNull('consent_date')
                ->orderBy('sort_order')
                ->orderByDesc('id')
                ->limit(3)
                ->get()
                ->map(fn (Testimonial $item) => [
                    'display_name' => $item->display_name,
                    'ordered_product' => $item->ordered_product,
                    'review_text' => $item->review_text,
                    'rating' => $item->rating,
                    'image_url' => $item->photo_path ? (preg_match('~^https?://~i', $item->photo_path) === 1 ? $item->photo_path : Storage::disk('public')->url($item->photo_path)) : null,
                    'image_alt' => $item->photo_alt,
                ]);
        } catch (QueryException $exception) {
            report($exception);
        }

        try {
            $collaborations = Collaboration::query()
                ->where('status', 'published')
                ->whereNotNull('permission_reference')
                ->whereNotNull('permission_date')
                ->orderBy('sort_order')
                ->orderByDesc('id')
                ->limit(3)
                ->get()
                ->map(fn (Collaboration $item) => [
                    'organization_name' => $item->organization_name,
                    'merchandise_type' => $item->merchandise_type,
                    'short_description' => $item->short_description,
                    'logo_url' => $item->logo_path ? (preg_match('~^https?://~i', $item->logo_path) === 1 ? $item->logo_path : Storage::disk('public')->url($item->logo_path)) : null,
                    'result_images' => collect($item->result_images ?? [])->map(fn ($path) => [
                        'url' => preg_match('~^https?://~i', $path) === 1 ? $path : Storage::disk('public')->url($path),
                        'alt' => $item->organization_name,
                    ])->all(),
                ]);
        } catch (QueryException $exception) {
            report($exception);
        }

        return view('public.home.index', [
            'featuredProducts' => $products,
            'featuredImages' => $images,
            'featuredPricing' => $pricing,
            'collaborations' => $collaborations,
            'galleryPreview' => $galleryPreview,
            'testimonialPreview' => $testimonialPreview,
            'siteSettings' => $siteSettings,
        ]);
    }
}
