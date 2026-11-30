<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Collaboration;
use App\Models\GalleryItem;
use App\Models\Order;
use App\Models\OrderRequest;
use App\Models\Product;
use App\Models\Testimonial;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $orderStatuses = collect(OrderStatus::cases())->mapWithKeys(fn ($status) => [
            $status->value => ['label' => $status->label(), 'count' => Order::where('status', $status->value)->count()],
        ]);

        return view('admin.dashboard.index', [
            'productCount' => Product::count(),
            'activeProductCount' => Product::where('status', 'active')->count(),
            'categoryCount' => Category::where('is_active', true)->count(),
            'publishedGalleryCount' => GalleryItem::query()->where('status', 'published')
                ->whereHas('category', fn ($query) => $query->where('is_active', true))
                ->whereHas('photos')->count(),
            'publishedTestimonialCount' => Testimonial::query()->where('status', 'published')
                ->whereNotNull('consent_reference')->whereNotNull('consent_date')->count(),
            'publishedCollaborationCount' => Collaboration::query()->where('status', 'published')
                ->whereNotNull('permission_reference')->whereNotNull('permission_date')->count(),
            'orderCount' => Order::count(),
            'activeOrderCount' => Order::whereNotIn('status', [OrderStatus::Completed->value, OrderStatus::Cancelled->value])->count(),
            'newRequestCount' => OrderRequest::where('status', RequestStatus::New->value)->count(),
            'monthlySales' => (int) Order::whereNot('status', OrderStatus::Cancelled->value)
                ->whereBetween('ordered_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('total'),
            'orderStatuses' => $orderStatuses,
            'recentOrders' => Order::with('customer')->latest('ordered_at')->limit(6)->get(),
        ]);
    }
}
