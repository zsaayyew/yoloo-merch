<?php

namespace App\Http\Controllers\PublicSite\CompanyProfile;

use App\Http\Controllers\Controller;
use App\Models\Collaboration;
use App\Models\Testimonial;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(): View
    {
        $testimonials = new Collection;
        $collaborations = new Collection;
        try {
            $testimonials = Testimonial::published()
                ->whereNotNull('consent_reference')
                ->whereNotNull('consent_date')
                ->orderBy('sort_order')->orderByDesc('id')->get()->map(fn (Testimonial $item) => [
                'display_name' => $item->display_name,
                'ordered_product' => $item->ordered_product,
                'review_text' => $item->review_text,
                'rating' => $item->rating,
                'image_url' => $item->photo_path ? $this->mediaUrl($item->photo_path) : null,
                'image_alt' => $item->photo_alt,
            ]);
            $collaborations = Collaboration::published()
                ->whereNotNull('permission_reference')
                ->whereNotNull('permission_date')
                ->orderBy('sort_order')->orderByDesc('id')->get()->map(fn (Collaboration $item) => [
                'organization_name' => $item->organization_name,
                'merchandise_type' => $item->merchandise_type,
                'short_description' => $item->short_description,
                'logo_url' => $item->logo_path ? $this->mediaUrl($item->logo_path) : null,
                'result_images' => collect($item->result_images ?? [])->map(fn ($path) => ['url' => $this->mediaUrl($path), 'alt' => $item->organization_name])->all(),
            ]);
        } catch (QueryException) {
            // The page remains available when the content migration has not been applied.
        }

        return view('public.reviews.index', compact('testimonials', 'collaborations'));
    }

    private function mediaUrl(string $path): string
    {
        return preg_match('~^https?://~i', $path) === 1
            ? $path
            : Storage::disk('public')->url($path);
    }
}
