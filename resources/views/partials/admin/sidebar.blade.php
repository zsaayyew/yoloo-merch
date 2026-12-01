@php
    $adminNavigation = [
        ['label' => 'Ringkasan', 'route' => 'admin.dashboard', 'icon' => 'dashboard'],
        ['label' => 'Pesanan', 'route' => 'admin.orders.index', 'icon' => 'orders'],
        ['label' => 'Pelanggan', 'route' => 'admin.customers.index', 'icon' => 'customers'],
        ['label' => 'Produk', 'route' => 'admin.products.index', 'icon' => 'products'],
        ['label' => 'Kategori', 'route' => 'admin.categories.index', 'icon' => 'categories'],
        ['label' => 'Harga', 'route' => 'admin.pricing.index', 'icon' => 'pricing'],
        ['label' => 'Galeri', 'route' => 'admin.content.gallery.index', 'icon' => 'gallery'],
        ['label' => 'Kategori galeri', 'route' => 'admin.content.gallery-categories.index', 'icon' => 'gallery-categories'],
        ['label' => 'Ulasan', 'route' => 'admin.content.testimonials.index', 'icon' => 'reviews'],
        ['label' => 'Kolaborasi', 'route' => 'admin.content.collaborations.index', 'icon' => 'collaborations'],
        ['label' => 'Konten & kontak', 'route' => 'admin.content.settings.edit', 'icon' => 'settings'],
        ['label' => 'Pengeluaran', 'route' => 'admin.expenses.index', 'icon' => 'expenses'],
        ['label' => 'Kategori biaya', 'route' => 'admin.expense-categories.index', 'icon' => 'expense-categories'],
        ['label' => 'Invoice', 'route' => 'admin.invoices.index', 'icon' => 'invoices'],
        ['label' => 'Laporan', 'route' => 'admin.reports.index', 'icon' => 'reports'],
        ['label' => 'Instruksi QRIS', 'route' => 'admin.payment-settings.show', 'icon' => 'qris'],
    ];
    if (auth()->user()?->isOwner()) {
        $adminNavigation[] = ['label' => 'Akun Admin', 'route' => 'admin.users.index', 'icon' => 'users'];
    }
    $activeRoute = request()->route()?->getName();
    $routeParents = [
        'admin.products.' => 'admin.products.index',
        'admin.categories.' => 'admin.categories.index',
        'admin.pricing.' => 'admin.pricing.index',
        'admin.orders.' => 'admin.orders.index',
        'admin.invoices.' => 'admin.invoices.index',
        'admin.expenses.' => 'admin.expenses.index',
        'admin.expense-categories.' => 'admin.expense-categories.index',
        'admin.reports.' => 'admin.reports.index',
        'admin.users.' => 'admin.users.index',
        'admin.content.gallery.' => 'admin.content.gallery.index',
        'admin.content.gallery-categories.' => 'admin.content.gallery-categories.index',
        'admin.content.testimonials.' => 'admin.content.testimonials.index',
        'admin.content.collaborations.' => 'admin.content.collaborations.index',
    ];
    $activeParent = collect($routeParents)->first(fn ($parent, $prefix) => str_starts_with($activeRoute ?? '', $prefix));
@endphp
<aside class="border-b border-[#17383B]/10 bg-white lg:fixed lg:inset-y-0 lg:left-0 lg:z-30 lg:flex lg:w-64 lg:flex-col lg:border-b-0 lg:border-r">
    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 border-b border-[#17383B]/10 px-5 py-4" aria-label="YOLOO Merch Admin - Ringkasan">
        <img src="{{ asset('images/brand/yoloo-symbol.png') }}" alt="" width="48" height="48" class="h-10 w-10 object-contain">
        <span class="leading-tight"><span class="block text-sm font-black tracking-wide text-[#17383B]">YOLOO MERCH</span><span class="mt-1 block text-xs font-medium text-[#17383B]/60">Admin workspace</span></span>
    </a>
    <nav aria-label="Navigasi admin" class="flex gap-2 overflow-x-auto px-3 py-3 lg:flex-1 lg:flex-col lg:overflow-y-auto lg:px-3 lg:py-6">
        @foreach ($adminNavigation as $item)
            @if (\Illuminate\Support\Facades\Route::has($item['route']))
                @php($selected = $activeRoute === $item['route'] || $activeParent === $item['route'])
                <a href="{{ route($item['route']) }}" @if ($selected) aria-current="page" @endif class="inline-flex min-h-12 shrink-0 items-center gap-3 rounded-xl px-3 text-sm font-semibold transition hover:bg-[#DDF4F1] hover:text-[#124f53] lg:w-full {{ $selected ? 'bg-[#DDF4F1] text-[#124f53]' : 'text-[#17383B]/75' }}">
                    <span aria-hidden="true" class="grid h-9 w-9 shrink-0 place-items-center rounded-lg {{ $selected ? 'bg-white text-[#124f53]' : 'bg-[#F8F8F8] text-[#42666A]' }}">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            @switch($item['icon'])
                                @case('dashboard')<rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/>@break
                                @case('orders')<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4.5h6M8.5 10h7M8.5 14h7M8.5 18h4"/>@break
                                @case('customers')<path d="M16 20v-1.5a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4V20"/><circle cx="9.5" cy="7.5" r="3.5"/><path d="M16 4.2a3.5 3.5 0 0 1 0 6.6M17 14.5a4 4 0 0 1 4 4V20"/>@break
                                @case('products')<path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z"/><path d="m4.5 7.7 7.5 4.4 7.5-4.4M12 12.1V21"/>@break
                                @case('categories')<path d="M3.5 5.5h7l2 2h8v11h-17z"/><path d="M3.5 8h17"/>@break
                                @case('pricing')<circle cx="12" cy="12" r="9"/><path d="M15.5 8.5c-.7-.8-1.8-1.2-3.2-1.2-1.7 0-2.8.8-2.8 2s1 1.8 2.8 2.2 2.8 1 2.8 2.3-1.2 2.2-3.1 2.2c-1.4 0-2.7-.5-3.6-1.5M12 5.5v13"/>@break
                                @case('gallery')<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9" r="1.5"/><path d="m4 17 5-5 3 3 3.5-4 4.5 5"/>@break
                                @case('gallery-categories')<path d="M3 6a2 2 0 0 1 2-2h5l2 2h7a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M3.5 9h17"/>@break
                                @case('reviews')<path d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5H7l-4 2v-5.5A7.5 7.5 0 1 1 20 11.5Z"/><path d="M8 11.5h.01M12 11.5h.01M16 11.5h.01"/>@break
                                @case('collaborations')<path d="m9.5 14.5 5-5M7.5 16.5l-1 1a4 4 0 0 1-5.7-5.7l4-4a4 4 0 0 1 5.7 0M16.5 7.5l1-1a4 4 0 0 1 5.7 5.7l-4 4a4 4 0 0 1-5.7 0"/>@break
                                @case('settings')<path d="M4 6h16M4 12h16M4 18h16"/><circle cx="9" cy="6" r="2" fill="white"/><circle cx="15" cy="12" r="2" fill="white"/><circle cx="8" cy="18" r="2" fill="white"/>@break
                                @case('expenses')<path d="M6 3.5h12v17l-2.5-1.7-3.5 1.7-3.5-1.7L6 20.5z"/><path d="M9 8h6M9 12h6M9 16h3"/>@break
                                @case('expense-categories')<path d="M3.5 5.5h7l2 2h8v11h-17z"/><path d="M3.5 8h17M8 12h8M8 15.5h5"/>@break
                                @case('invoices')<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v5h5M9 12h6M9 16h6"/>@break
                                @case('reports')<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/><path d="m3 7 5-3 5 5 6-5"/>@break
                                @case('qris')<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M6 6h1M17 6h1M6 17h1M14 14h3v3h-3zM19 14v2M19 19h2M14 20v1"/>@break
                                @case('users')<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20v-1.5A4.5 4.5 0 0 1 7 14h4a4.5 4.5 0 0 1 4.5 4.5V20M16 4.8a3.5 3.5 0 0 1 0 6.4M18 14.5a4 4 0 0 1 3.5 4V20"/>@break
                            @endswitch
                        </svg>
                    </span>
                    <span class="truncate">{{ $item['label'] }}</span>
                </a>
            @endif
        @endforeach
    </nav>
    <div class="hidden border-t border-[#17383B]/10 p-4 text-xs text-[#17383B]/55 lg:block">YOLOO Merch · Admin</div>
</aside>
