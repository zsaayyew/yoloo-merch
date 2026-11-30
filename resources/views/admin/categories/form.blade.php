{{-- PAGE-ADM-004: create and edit category. --}}
@extends('layouts.admin')
@section('title', $category->exists ? 'Edit Kategori' : 'Tambah Kategori')
@section('content')
<div class="mx-auto max-w-3xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
    <header><p class="text-sm font-bold uppercase tracking-wide text-[#14747b]">Katalog / Kategori</p><h1 class="mt-2 text-3xl font-black text-[#17383B]">{{ $category->exists ? 'Edit kategori' : 'Tambah kategori' }}</h1></header>
    <form method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="space-y-5 rounded-3xl border border-[#17383B]/10 bg-white p-6 shadow-sm sm:p-8">
        @csrf @if ($category->exists) @method('PUT') @endif
        <label class="block text-sm font-bold text-[#17383B]">Nama kategori<input name="name" required maxlength="120" value="{{ old('name', $category->name) }}" class="mt-2 block w-full">@error('name')<span class="mt-1 block text-sm text-red-700">{{ $message }}</span>@enderror</label>
        <label class="block text-sm font-bold text-[#17383B]">Slug (opsional)<input name="slug" maxlength="140" value="{{ old('slug', $category->slug) }}" class="mt-2 block w-full">@error('slug')<span class="mt-1 block text-sm text-red-700">{{ $message }}</span>@enderror</label>
        <label class="block text-sm font-bold text-[#17383B]">Deskripsi<textarea name="description" rows="3" class="mt-2 block w-full">{{ old('description', $category->description) }}</textarea></label>
        <div class="grid gap-5 sm:grid-cols-2"><label class="block text-sm font-bold text-[#17383B]">Urutan tampil<input type="number" min="0" name="sort_order" value="{{ old('sort_order', $category->sort_order ?? 0) }}" class="mt-2 block w-full"></label><label class="flex min-h-11 items-center gap-3 pt-5 text-sm font-semibold text-[#17383B]"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active ?? true))> Aktif di katalog</label></div>
        <div class="flex flex-wrap gap-3 border-t border-[#17383B]/10 pt-5"><button class="min-h-12 rounded-full bg-[#17383B] px-6 font-bold text-white">Simpan kategori</button><a href="{{ route('admin.categories.index') }}" class="inline-flex min-h-12 items-center rounded-full border border-[#17383B]/20 px-6 font-bold text-[#17383B]">Batal</a></div>
    </form>
</div>
@endsection
