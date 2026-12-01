{{-- PAGE-CP-004: Light gallery intro keeps focus on published work and filters. --}}
<section aria-labelledby="gallery-title" class="bg-[#F8F8F8] text-[#17383B]">
    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-14 lg:px-8">
        <p class="text-sm font-extrabold uppercase tracking-[0.16em] text-[#14747b]">Dari ide menjadi karya</p>
        <h1 id="gallery-title" class="mt-3 text-4xl font-black tracking-tight sm:text-5xl">Galeri hasil karya</h1>
        <p class="mt-4 max-w-2xl text-base leading-7 text-[#17383B]/75">Jelajahi pilihan merchandise custom lewat foto dan cerita di balik setiap karya.</p>
        @if ($galleryCategories->isNotEmpty() && $galleryItems->isNotEmpty())
            <div class="mt-7 flex flex-wrap gap-2" role="group" aria-label="Filter kategori galeri">
                <button type="button" data-gallery-filter="all" aria-pressed="true" class="min-h-10 rounded-full border border-[#17383B]/15 bg-[#58C0C8] px-4 py-2 text-sm font-bold text-[#17383B] aria-pressed:ring-2 aria-pressed:ring-[#17383B] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#14747b]">Semua karya</button>
                @foreach ($galleryCategories as $category)
                    <button type="button" data-gallery-filter="{{ $category['slug'] }}" aria-pressed="false" class="min-h-10 rounded-full border border-[#17383B]/20 bg-white px-4 py-2 text-sm font-semibold text-[#17383B] hover:bg-[#DDF4F1] aria-pressed:bg-[#58C0C8] aria-pressed:font-bold focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#14747b]">{{ $category['name'] }}</button>
                @endforeach
            </div>
            <p class="sr-only" data-gallery-filter-status aria-live="polite"></p>
        @endif
    </div>
</section>
