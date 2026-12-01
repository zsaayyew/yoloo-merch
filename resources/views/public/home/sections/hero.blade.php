{{-- PAGE-CP-001: Hero follows brand reference with a clear heading and two equal actions. --}}
<section aria-labelledby="home-hero-title" class="overflow-hidden bg-[#E87830] text-[#17383B]">
    <div class="mx-auto grid max-w-7xl items-center gap-10 px-4 py-14 sm:px-6 sm:py-20 lg:grid-cols-[1.1fr_0.9fr] lg:px-8 lg:py-24">
        <div class="relative z-10 max-w-2xl">
            <p class="inline-flex rounded-full border border-[#17383B]/15 bg-[#F8E6D5] px-4 py-2 text-xs font-extrabold uppercase tracking-[0.16em]">{{ $siteSettings['home_hero_eyebrow'] ?? 'Your Personal Merchandise Solution' }}</p>
            <h1 id="home-hero-title" class="mt-6 max-w-xl text-4xl font-black leading-[1.05] tracking-tight sm:text-5xl lg:text-6xl">{{ $siteSettings['home_hero_title'] ?? 'Bawa idemu jadi merchandise.' }}</h1>
            <p class="mt-5 max-w-xl text-base leading-7 text-[#17383B]/90 sm:text-lg sm:leading-8">{{ $siteSettings['home_hero_description'] ?? 'Temukan pin, stiker, keychain, dan merchandise custom untuk kebutuhanmu.' }}</p>
            <div class="mt-8 grid max-w-[30rem] grid-cols-1 gap-3 sm:grid-cols-2">
                @if (\Illuminate\Support\Facades\Route::has('catalog.index'))
                    <a href="{{ route('catalog.index') }}" class="inline-flex min-h-12 items-center justify-center rounded-full bg-[#17383B] px-5 py-3 text-center text-sm font-bold text-white shadow-sm hover:bg-[#245358] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">Jelajahi Katalog <span aria-hidden="true" class="ml-2">→</span></a>
                @endif
                <a href="{{ route('about') }}" class="inline-flex min-h-12 items-center justify-center rounded-full border-2 border-[#17383B] bg-[#58C0C8] px-5 py-3 text-center text-sm font-bold text-[#17383B] hover:bg-[#75d1d6] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">Kenali YOLOO Merch</a>
            </div>
        </div>
        <div class="relative mx-auto w-full max-w-[27rem]">
            <div aria-hidden="true" class="absolute -right-4 top-6 h-24 w-24 rounded-full bg-[#58C0C8] sm:-right-7 sm:h-28 sm:w-28"></div>
            <div aria-hidden="true" class="absolute -bottom-4 -left-5 h-20 w-20 rotate-12 rounded-3xl bg-[#E8C050]"></div>
            <div class="relative rounded-[2rem] bg-[#DDF4F1] p-5 sm:p-7">
                <img src="{{ asset('images/brand/yoloo-mascot.png') }}" alt="Maskot YOLOO Merch" width="1200" height="1200" fetchpriority="high" class="mx-auto max-h-[24rem] w-full object-contain">
            </div>
        </div>
    </div>
</section>
