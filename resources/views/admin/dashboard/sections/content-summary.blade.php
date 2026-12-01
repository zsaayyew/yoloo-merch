<section>
    <div class="mb-3 flex flex-wrap items-end justify-between gap-3">
        <div><h2 class="text-lg font-black text-[#17383B]">Konten &amp; katalog</h2><p class="text-sm text-[#17383B]/65">Data publik yang dikelola dari panel admin.</p></div>
        <a href="{{ route('admin.content.gallery.index') }}" class="text-sm font-bold text-[#124f53] underline underline-offset-4">Kelola galeri</a>
    </div>
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['Produk aktif', $activeProductCount, route('admin.products.index')],
            ['Kategori aktif', $categoryCount, route('admin.categories.index')],
            ['Galeri terbit', $publishedGalleryCount, route('admin.content.gallery.index')],
            ['Ulasan & kolaborasi', $publishedTestimonialCount + $publishedCollaborationCount, route('admin.content.testimonials.index')],
        ] as [$label, $count, $url])
            <a href="{{ $url }}" class="rounded-2xl border border-[#17383B]/10 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                <p class="text-sm font-semibold text-[#17383B]/60">{{ $label }}</p><p class="mt-2 text-3xl font-black text-[#17383B]">{{ number_format($count) }}</p>
            </a>
        @endforeach
    </div>
    <p class="mt-3 text-xs text-[#17383B]/55">Total produk tersimpan: {{ $productCount }}. Informasi website dikelola di <a href="{{ route('admin.content.settings.edit') }}" class="font-semibold text-[#124f53] underline underline-offset-2">Konten &amp; kontak</a>. Kolaborasi terbit: {{ $publishedCollaborationCount }}.</p>
</section>
