@extends('layouts.admin')

@section('title', 'Kategori Galeri')

@section('content')
<div class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm font-bold uppercase tracking-wide text-[#14747b]">Konten / Galeri</p>
            <h1 class="mt-2 text-3xl font-black text-[#17383B]">Kategori galeri</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-[#17383B]/70">Kategori aktif menjadi pilihan filter di halaman galeri publik. Menonaktifkan kategori tidak menghapus karya yang sudah tersimpan.</p>
        </div>
        <a href="{{ route('admin.content.gallery-categories.create') }}" class="inline-flex min-h-12 items-center rounded-full bg-[#17383B] px-5 font-bold text-white transition hover:bg-[#245358]">Tambah kategori <span aria-hidden="true" class="ml-2">+</span></a>
    </header>

    @if ($errors->has('category'))
        <p class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm font-semibold text-red-800" role="alert">{{ $errors->first('category') }}</p>
    @endif

    <div class="overflow-hidden rounded-3xl border border-[#17383B]/10 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[42rem] text-left text-sm">
                <thead class="bg-[#DDF4F1] text-[#17383B]"><tr><th class="px-5 py-4">Kategori</th><th class="px-5 py-4">Karya</th><th class="px-5 py-4">Urutan</th><th class="px-5 py-4">Status</th><th class="px-5 py-4"><span class="sr-only">Aksi</span></th></tr></thead>
                <tbody class="divide-y divide-[#17383B]/10">
                    @forelse ($categories as $category)
                        <tr class="hover:bg-[#F8F8F8]">
                            <td class="px-5 py-4"><span class="font-bold text-[#17383B]">{{ $category->name }}</span><span class="mt-1 block text-xs text-[#17383B]/60">{{ $category->slug }}</span></td>
                            <td class="px-5 py-4 text-[#17383B]/75">{{ $category->items_count }} karya</td>
                            <td class="px-5 py-4 text-[#17383B]/75">{{ $category->sort_order }}</td>
                            <td class="px-5 py-4"><span class="rounded-full px-3 py-1 text-xs font-bold {{ $category->is_active ? 'bg-[#DDF4F1] text-[#124f53]' : 'bg-slate-100 text-slate-700' }}">{{ $category->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td class="px-5 py-4"><div class="flex items-center gap-4"><a href="{{ route('admin.content.gallery-categories.edit', $category) }}" class="font-bold text-[#124f53] underline underline-offset-4">Edit</a>@if ($category->is_active)<form method="POST" action="{{ route('admin.content.gallery-categories.destroy', $category) }}" onsubmit="return confirm('Nonaktifkan kategori ini? Karya tersimpan tetap ada.')">@csrf @method('DELETE')<button type="submit" class="font-semibold text-red-700 underline underline-offset-4">Nonaktifkan</button></form>@endif</div></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-12 text-center"><p class="font-bold text-[#17383B]">Belum ada kategori galeri.</p><p class="mt-1 text-sm text-[#17383B]/65">Tambahkan kategori agar karya dapat disaring di halaman publik.</p></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($categories->hasPages())<div class="border-t border-[#17383B]/10 px-5 py-4">{{ $categories->links() }}</div>@endif
    </div>
</div>
@endsection
