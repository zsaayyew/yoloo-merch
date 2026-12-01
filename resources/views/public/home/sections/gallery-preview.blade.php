{{-- Karya yang tampil di pratinjau berasal dari album galeri published di ADM. --}}
@if ($galleryPreview->isNotEmpty())
    <section aria-labelledby="home-gallery-title" class="bg-[#F8F8F8]">
        <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-16 lg:px-8">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-sm font-extrabold uppercase tracking-[0.16em] text-[#14747b]">Dari ide menjadi karya</p>
                    <h2 id="home-gallery-title" class="mt-2 text-3xl font-black tracking-tight text-[#17383B] sm:text-4xl">Sekilas galeri</h2>
                </div>
                <a href="{{ route('gallery') }}" class="inline-flex min-h-11 items-center rounded-full border border-[#17383B]/20 bg-white px-5 font-bold text-[#124f53] transition hover:bg-[#DDF4F1] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#14747b]">
                    Lihat semua karya <span aria-hidden="true" class="ml-2">→</span>
                </a>
            </div>

            <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($galleryPreview as $item)
                    @php($cover = $item['photos'][0] ?? null)
                    @if ($cover)
                        <article class="group overflow-hidden rounded-3xl border border-[#17383B]/10 bg-white shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-lg">
                            <a href="{{ route('gallery') }}" class="block focus-visible:outline focus-visible:outline-4 focus-visible:outline-offset-[-4px] focus-visible:outline-[#14747b]" aria-label="Lihat galeri: {{ $item['title'] }}">
                                <div class="relative overflow-hidden">
                                    <img src="{{ $cover['url'] }}" alt="{{ $cover['alt'] }}" loading="lazy" class="aspect-[4/3] w-full object-cover transition duration-300 group-hover:scale-[1.02]">
                                    @if (count($item['photos']) > 1)
                                        <span class="absolute bottom-3 right-3 rounded-full bg-white/95 px-3 py-1 text-xs font-bold text-[#17383B]">{{ count($item['photos']) }} foto</span>
                                    @endif
                                </div>
                                <div class="p-5">
                                    @if (!empty($item['category_name']))<p class="text-xs font-extrabold uppercase tracking-wide text-[#14747b]">{{ $item['category_name'] }}</p>@endif
                                    <h3 class="mt-2 text-lg font-extrabold leading-snug text-[#17383B]">{{ $item['title'] }}</h3>
                                </div>
                            </a>
                        </article>
                    @endif
                @endforeach
            </div>
        </div>
    </section>
@endif
