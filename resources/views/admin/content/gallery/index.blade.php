{{-- ADM gallery work albums --}}
@extends('layouts.admin')

@section('title', 'Galeri')

@section('content')
<div class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
    <header class="flex flex-wrap items-end justify-between gap-4"><div><p class="text-sm font-bold uppercase tracking-wide text-[#14747b]">Konten</p><h1 class="mt-2 text-3xl font-black text-[#17383B]">Galeri</h1><p class="mt-2 text-sm text-[#17383B]/70">Kelola karya, deskripsi, kategori, dan beberapa foto dalam satu album.</p></div><div class="flex flex-wrap gap-3"><a href="{{ route('admin.content.gallery-categories.index') }}" class="inline-flex min-h-12 items-center rounded-full border border-[#17383B]/20 bg-white px-5 font-bold text-[#17383B] hover:bg-[#DDF4F1]">Atur kategori</a><a href="{{ route('admin.content.gallery.create') }}" class="inline-flex min-h-12 items-center rounded-full bg-[#17383B] px-5 font-bold text-white hover:bg-[#245358]">Tambah karya <span aria-hidden="true" class="ml-2">+</span></a></div></header>
    <div class="overflow-hidden rounded-3xl border border-[#17383B]/10 bg-white shadow-sm">
        <div class="overflow-x-auto"><table class="w-full min-w-[44rem] text-left text-sm"><thead class="bg-[#DDF4F1]"><tr><th class="px-5 py-4">Karya</th><th class="px-5 py-4">Kategori</th><th class="px-5 py-4">Foto</th><th class="px-5 py-4">Status</th><th class="px-5 py-4"><span class="sr-only">Aksi</span></th></tr></thead><tbody class="divide-y divide-[#17383B]/10">
        @forelse ($galleryItems as $item)
            <tr class="hover:bg-[#F8F8F8]"><td class="px-5 py-4"><span class="font-bold text-[#17383B]">{{ $item->title }}</span>@if ($item->description)<span class="mt-1 block max-w-md line-clamp-2 text-xs leading-5 text-[#17383B]/65">{{ $item->description }}</span>@endif</td><td class="px-5 py-4 text-[#17383B]/75">{{ $item->category?->name ?? '—' }}</td><td class="px-5 py-4 text-[#17383B]/75">{{ $item->photos->count() }} foto</td><td class="px-5 py-4"><span class="rounded-full px-3 py-1 text-xs font-bold {{ $item->status === 'published' ? 'bg-[#DDF4F1] text-[#124f53]' : 'bg-amber-100 text-amber-900' }}">{{ $item->status === 'published' ? 'Terbit' : 'Draft' }}</span></td><td class="px-5 py-4"><div class="flex items-center gap-3"><a href="{{ route('admin.content.gallery.edit', $item) }}" class="font-bold text-[#124f53] underline underline-offset-4">Edit</a><form method="POST" action="{{ route('admin.content.gallery.destroy', $item) }}" onsubmit="return confirm('Hapus karya galeri ini beserta fotonya?')">@csrf @method('DELETE')<button class="font-semibold text-red-700 underline underline-offset-4">Hapus</button></form></div></td></tr>
        @empty
            <tr><td colspan="5" class="px-5 py-12 text-center"><p class="font-bold text-[#17383B]">Belum ada karya galeri.</p><p class="mt-1 text-sm text-[#17383B]/65">Tambahkan karya pertama beserta foto-fotonya.</p></td></tr>
        @endforelse
        </tbody></table></div>
        @if ($galleryItems->hasPages())<div class="border-t border-[#17383B]/10 px-5 py-4">{{ $galleryItems->links() }}</div>@endif
    </div>
</div>
@endsection
