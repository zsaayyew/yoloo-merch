@extends('layouts.admin')

@section('title', 'Konten & Kontak')

@section('content')
    @php
        $sections = [
            'Kontak dan usaha' => [
                'business_name' => ['Nama usaha', 'YOLOO Merch', 1],
                'contact_whatsapp' => ['Nomor WhatsApp', '+62 851-1131-0591', 1],
                'contact_email' => ['Email', 'yoloomerch@gmail.com', 1],
                'instagram_handle' => ['Akun Instagram', '@yoloo.merch', 1],
                'contact_address' => ['Alamat usaha', 'Jl. Macan No.32B, Mamajang Dalam, Kec. Mamajang, Kota Makassar, Sulawesi Selatan 90132', 2],
                'business_hours' => ['Jam operasional', "Senin–Sabtu: 08.00–21.00 WITA\nMinggu: Tutup", 2],
            ],
            'Beranda' => [
                'home_hero_eyebrow' => ['Teks label headline', 'Your Personal Merchandise Solution', 1],
                'home_hero_title' => ['Headline utama', 'Bawa idemu jadi merchandise.', 1],
                'home_hero_description' => ['Deskripsi headline', 'Temukan pin, stiker, keychain, dan merchandise custom untuk kebutuhanmu.', 2],
                'home_intro_title' => ['Judul pengenalan', 'Merchandise untuk ide yang ingin dibagikan.', 1],
                'home_intro_body' => ['Deskripsi pengenalan', 'YOLOO Merch menyediakan layanan pembuatan merchandise custom dan printing. Lihat produk yang tersedia dan informasi setiap pilihan melalui katalog.', 3],
            ],
            'Tentang Kami' => [
                'about_tagline' => ['Kalimat pengantar', 'Solusi merchandise personal untuk setiap ide.', 1],
                'about_paragraph_1' => ['Profil usaha — paragraf 1', 'YOLOO Merch adalah layanan pembuatan merchandise yang berfokus pada solusi personal untuk kebutuhan brand, komunitas, maupun individu.', 3],
                'about_paragraph_2' => ['Profil usaha — paragraf 2', 'Kami menyediakan merchandise custom dan layanan printing. Pilihan produk dan variasi yang tersedia dapat dijelajahi melalui katalog.', 3],
            ],
        ];
    @endphp
    <header><p class="text-sm font-bold uppercase tracking-wide text-[#14747b]">Konten website</p><h1 class="mt-2 text-3xl font-black text-[#17383B]">Konten & kontak</h1><p class="mt-2 max-w-3xl text-sm leading-6 text-[#17383B]/70">Perubahan disimpan sebagai informasi publik dan langsung digunakan halaman website. Data kontak awal berasal dari informasi yang telah dikonfirmasi pemilik.</p></header>
    <form method="POST" action="{{ route('admin.content.settings.update') }}" class="mt-6 max-w-4xl space-y-5">@csrf @method('PUT')
        @foreach($sections as $sectionTitle=>$fields)
            <section class="rounded-3xl border border-[#17383B]/10 bg-white p-6 shadow-sm sm:p-8"><h2 class="text-xl font-black text-[#17383B]">{{ $sectionTitle }}</h2><div class="mt-5 grid gap-5 md:grid-cols-2">@foreach($fields as $key=>[$label,$fallback,$rows])<label class="block text-sm font-bold text-[#17383B] {{ $rows > 1 ? 'md:col-span-2' : '' }}">{{ $label }}@if($rows===1)<input name="{{ $key }}" required maxlength="1000" value="{{ old($key,$settings[$key] ?? $fallback) }}" class="mt-1 min-h-12 w-full rounded-xl border border-[#17383B]/20 px-4">@else<textarea name="{{ $key }}" required maxlength="1000" rows="{{ $rows }}" class="mt-1 w-full rounded-xl border border-[#17383B]/20 px-4 py-3">{{ old($key,$settings[$key] ?? $fallback) }}</textarea>@endif<x-input-error :messages="$errors->get($key)" class="mt-2" /></label>@endforeach</div></section>
        @endforeach
        <div class="sticky bottom-3 flex justify-end rounded-2xl border border-[#17383B]/10 bg-white/95 p-3 shadow-lg backdrop-blur"><button class="min-h-12 rounded-full bg-[#17383B] px-7 font-bold text-white">Simpan dan publikasikan</button></div>
    </form>
@endsection
