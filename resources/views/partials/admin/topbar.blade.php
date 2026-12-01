{{--
    ADM - Header dashboard (nama pengguna, role, logout)
    Domain  : PRD-04 ADM - Admin Dashboard & CMS (Taufik)
    Catatan : Warna mengikuti palet website publik (teal #14747b, ink #181818).
--}}
<header class="sticky top-0 z-20 flex min-h-14 items-center justify-between border-b border-[#17383B]/10 bg-white/95 px-4 py-3 backdrop-blur sm:px-6">
    <div class="text-sm text-[#17383B]/70">
        @auth
            <span class="font-bold text-[#17383B]">{{ auth()->user()->name }}</span>
            <span class="ml-1 rounded-full bg-[#DDF4F1] px-2.5 py-1 text-xs font-bold uppercase tracking-wide text-[#124f53]">
                {{ auth()->user()->role?->label ?? 'Tanpa role' }}
            </span>
        @endauth
    </div>

    @auth
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit" class="min-h-10 rounded-full border border-[#17383B]/15 px-4 text-sm font-bold text-[#17383B] hover:bg-[#DDF4F1]">Keluar</button>
        </form>
    @endauth
</header>
