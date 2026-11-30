{{-- Kolaborasi berizin yang tampil di pratinjau berasal dari data ADM. --}}
@if ($collaborations->isNotEmpty())
    <section aria-labelledby="home-collaboration-title" class="bg-[#DDF4F1]">
        <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-16 lg:px-8">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-sm font-extrabold uppercase tracking-[0.16em] text-[#14747b]">Berkarya bersama</p>
                    <h2 id="home-collaboration-title" class="mt-2 text-3xl font-black tracking-tight text-[#17383B] sm:text-4xl">Kolaborasi</h2>
                </div>
                <a href="{{ route('reviews') }}#collaborations" class="inline-flex min-h-11 items-center rounded-full border border-[#17383B]/20 bg-white px-5 font-bold text-[#124f53] transition hover:bg-white/70 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#14747b]">
                    Lihat semua kolaborasi <span aria-hidden="true" class="ml-2">→</span>
                </a>
            </div>

            <div class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($collaborations as $collaboration)
                    @php($cover = $collaboration['result_images'][0] ?? null)
                    <article class="overflow-hidden rounded-3xl border border-[#17383B]/10 bg-white shadow-sm">
                        @if ($cover)
                            <img src="{{ $cover['url'] }}" alt="{{ $cover['alt'] }}" loading="lazy" class="aspect-[4/3] w-full object-cover">
                        @endif
                        <div class="p-5">
                            @if (!empty($collaboration['logo_url']))<img src="{{ $collaboration['logo_url'] }}" alt="Logo {{ $collaboration['organization_name'] }}" loading="lazy" class="mb-4 h-10 max-w-40 object-contain object-left">@endif
                            <h3 class="text-lg font-extrabold text-[#17383B]">{{ $collaboration['organization_name'] }}</h3>
                            @if (!empty($collaboration['merchandise_type']))<p class="mt-1 text-sm font-semibold text-[#14747b]">{{ $collaboration['merchandise_type'] }}</p>@endif
                            @if (!empty($collaboration['short_description']))<p class="mt-3 text-sm leading-6 text-[#17383B]/75">{{ $collaboration['short_description'] }}</p>@endif
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endif
