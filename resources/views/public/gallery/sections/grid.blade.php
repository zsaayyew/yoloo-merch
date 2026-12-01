{{-- Each card represents one work album and can contain multiple photos. --}}
<section aria-label="Foto galeri" class="bg-[#F8F8F8]">
    <div class="mx-auto max-w-7xl px-4 pb-14 sm:px-6 sm:pb-16 lg:px-8">
        @if ($galleryItems->isEmpty())
            <div class="rounded-3xl border border-dashed border-[#17383B]/20 bg-white px-6 py-12 text-center">
                <h2 class="text-xl font-extrabold text-[#17383B]">Galeri sedang disiapkan</h2>
                <p class="mx-auto mt-2 max-w-lg leading-7 text-[#17383B]/70">Foto akan tampil setelah karya dipublikasikan.</p>
                @if (\Illuminate\Support\Facades\Route::has('catalog.index'))<a href="{{ route('catalog.index') }}" class="mt-6 inline-flex min-h-11 items-center rounded-full bg-[#58C0C8] px-5 py-3 text-sm font-bold text-[#17383B] hover:bg-[#45aeb5]">Jelajahi katalog <span aria-hidden="true" class="ml-2">→</span></a>@endif
            </div>
        @else
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3" data-gallery-grid>
                @foreach ($galleryItems as $item)
                    @php($photos = $item['photos'] ?? [['url' => $item['image_url'], 'alt' => $item['alt_text'] ?? 'Foto karya']])
                    @php($cover = $photos[0] ?? null)
                    @if ($cover)
                        <article data-gallery-item data-category="{{ $item['category_slug'] }}" class="group overflow-hidden rounded-3xl border border-[#17383B]/10 bg-white shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-lg">
                            <button type="button" data-gallery-open data-gallery-photos="{{ json_encode($photos, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}" class="relative block w-full text-left focus-visible:outline focus-visible:outline-4 focus-visible:outline-offset-[-4px] focus-visible:outline-[#14747b]" aria-label="Lihat foto karya {{ $item['title'] }}">
                                <img src="{{ $cover['url'] }}" alt="{{ $cover['alt'] ?? $item['title'] }}" loading="lazy" class="aspect-[4/3] w-full object-cover transition duration-300 group-hover:scale-[1.02]">
                                @if (count($photos) > 1)<span class="absolute bottom-3 right-3 rounded-full bg-white/95 px-3 py-1 text-xs font-bold text-[#17383B]">{{ count($photos) }} foto</span>@endif
                            </button>
                            <div class="p-5">
                                <h2 class="text-lg font-extrabold leading-snug text-[#17383B]">{{ $item['title'] }}</h2>
                                @if (!empty($item['description']))<p class="mt-2 text-sm leading-6 text-[#17383B]/75">{{ $item['description'] }}</p>@endif
                                <button type="button" data-gallery-open data-gallery-photos="{{ json_encode($photos, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}" class="mt-4 inline-flex min-h-10 items-center font-bold text-[#124f53] underline decoration-[#58C0C8] decoration-2 underline-offset-4 hover:text-[#17383B]">Lihat foto <span aria-hidden="true" class="ml-2">→</span></button>
                            </div>
                        </article>
                    @endif
                @endforeach
            </div>
            <p hidden class="mt-5 rounded-2xl bg-white p-5 text-center text-[#17383B]/70" data-gallery-empty role="status">Belum ada karya pada kategori ini. <button type="button" data-gallery-reset class="ml-1 font-bold text-[#124f53] underline underline-offset-2">Tampilkan semua</button></p>
        @endif
    </div>

    @if ($galleryItems->isNotEmpty())
        <dialog data-gallery-lightbox aria-label="Foto karya" class="m-auto w-[min(96vw,70rem)] max-w-none rounded-3xl border border-white/60 bg-transparent p-0 text-[#17383B] shadow-2xl backdrop:bg-[#17383B]/75 backdrop:backdrop-blur-sm">
            <div class="overflow-hidden rounded-3xl bg-[#F8F8F8]">
                <div class="flex items-center justify-between gap-4 border-b border-[#17383B]/10 bg-white px-4 py-3 sm:px-6">
                    <p class="text-sm font-bold text-[#17383B]" data-gallery-dialog-caption></p>
                    <button type="button" data-gallery-close class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-[#DDF4F1] text-xl font-bold text-[#17383B] hover:bg-[#58C0C8] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#14747b]" aria-label="Tutup foto">×</button>
                </div>
                <div class="relative grid min-h-[50vh] place-items-center p-3 sm:p-6">
                    <button type="button" data-gallery-prev class="absolute left-3 z-10 grid h-11 w-11 place-items-center rounded-full bg-white/95 text-2xl shadow-md hover:bg-[#58C0C8] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#14747b]" aria-label="Foto sebelumnya">‹</button>
                    <img data-gallery-dialog-image src="" alt="" class="mx-auto max-h-[68vh] w-auto max-w-full rounded-xl object-contain">
                    <button type="button" data-gallery-next class="absolute right-3 z-10 grid h-11 w-11 place-items-center rounded-full bg-white/95 text-2xl shadow-md hover:bg-[#58C0C8] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#14747b]" aria-label="Foto berikutnya">›</button>
                </div>
                <p class="pb-4 text-center text-sm font-semibold text-[#17383B]/65" data-gallery-counter aria-live="polite"></p>
            </div>
        </dialog>
    @endif
</section>
