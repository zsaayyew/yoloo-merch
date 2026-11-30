@extends('layouts.admin')

@section('title', $category->exists ? 'Edit Kategori Galeri' : 'Tambah Kategori Galeri')

@section('content')
<div class="mx-auto max-w-3xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div><p class="text-sm font-bold uppercase tracking-wide text-[#14747b]">Konten / Galeri</p><h1 class="mt-2 text-3xl font-black text-[#17383B]">{{ $category->exists ? 'Edit kategori galeri' : 'Tambah kategori galeri' }}</h1><p class="mt-2 text-sm text-[#17383B]/70">Kategori aktif ditampilkan sebagai filter di galeri publik.</p></div>
        <a href="{{ route('admin.content.gallery-categories.index') }}" class="inline-flex min-h-11 items-center rounded-full border border-[#17383B]/20 bg-white px-5 font-bold text-[#17383B]">Kembali</a>
    </header>

    <form method="POST" action="{{ $category->exists ? route('admin.content.gallery-categories.update', $category) : route('admin.content.gallery-categories.store') }}" class="space-y-5 rounded-3xl border border-[#17383B]/10 bg-white p-5 shadow-sm sm:p-8">
        @csrf @if ($category->exists) @method('PUT') @endif
        <label class="block text-sm font-bold text-[#17383B]">Nama kategori <span class="text-red-700">*</span><input name="name" value="{{ old('name', $category->name) }}" required maxlength="100" class="mt-2 block w-full rounded-xl border-[#17383B]/20 focus:border-[#14747b] focus:ring-[#14747b]">@error('name')<span class="mt-1 block text-sm font-medium text-red-700">{{ $message }}</span>@enderror</label>
        <label class="block text-sm font-bold text-[#17383B]">Slug (opsional)<input name="slug" value="{{ old('slug', $category->slug) }}" maxlength="120" class="mt-2 block w-full rounded-xl border-[#17383B]/20 focus:border-[#14747b] focus:ring-[#14747b]" placeholder="Dibuat dari nama jika dikosongkan">@error('slug')<span class="mt-1 block text-sm font-medium text-red-700">{{ $message }}</span>@enderror</label>
        <label class="block text-sm font-bold text-[#17383B]">Urutan tampil<input type="number" name="sort_order" value="{{ old('sort_order', $category->sort_order ?? 0) }}" min="0" max="65535" class="mt-2 block w-full rounded-xl border-[#17383B]/20 focus:border-[#14747b] focus:ring-[#14747b]">@error('sort_order')<span class="mt-1 block text-sm font-medium text-red-700">{{ $message }}</span>@enderror</label>
        <label class="flex items-center gap-3 rounded-2xl bg-[#F8F8F8] p-4 text-sm font-semibold text-[#17383B]"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active ?? true)) class="rounded border-[#17383B]/30 text-[#14747b] focus:ring-[#14747b]">Aktif dan tersedia sebagai filter publik</label>
        @error('is_active')<p class="text-sm font-medium text-red-700">{{ $message }}</p>@enderror
        <div class="flex flex-wrap gap-3 border-t border-[#17383B]/10 pt-5"><button type="submit" class="inline-flex min-h-12 items-center rounded-full bg-[#17383B] px-6 font-bold text-white hover:bg-[#245358]">Simpan kategori</button><a href="{{ route('admin.content.gallery-categories.index') }}" class="inline-flex min-h-12 items-center rounded-full border border-[#17383B]/20 px-6 font-bold text-[#17383B] hover:bg-[#DDF4F1]">Batal</a></div>
    </form>
</div>
@endsection
