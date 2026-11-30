{{-- PAGE-CP-001: Pengenalan ringkas berdasarkan ruang lingkup usaha pada PRD. --}}
<section aria-labelledby="home-intro-title" class="bg-white">
    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-16 sm:px-6 sm:py-20 md:grid-cols-2 md:items-center lg:px-8">
        <div>
            <p class="text-sm font-extrabold uppercase tracking-[0.16em] text-[#14747b]">Kenalan dengan YOLOO</p>
            <h2 id="home-intro-title" class="mt-3 text-3xl font-black tracking-tight text-[#181818] sm:text-4xl">{{ $siteSettings['home_intro_title'] ?? 'Merchandise untuk ide yang ingin dibagikan.' }}</h2>
        </div>
        <div class="text-base leading-7 text-[#181818]/75 sm:text-lg sm:leading-8">
            <p>{{ $siteSettings['home_intro_body'] ?? 'YOLOO Merch menyediakan layanan pembuatan merchandise custom dan printing. Lihat produk yang tersedia dan informasi setiap pilihan melalui katalog.' }}</p>
            <a href="{{ route('about') }}" class="mt-6 inline-flex min-h-11 items-center font-bold text-[#181818] underline decoration-[#E87830] decoration-2 underline-offset-4 hover:decoration-[#181818] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#14747b]">Kenali YOLOO Merch <span aria-hidden="true" class="ml-2">→</span></a>
        </div>
    </div>
</section>
