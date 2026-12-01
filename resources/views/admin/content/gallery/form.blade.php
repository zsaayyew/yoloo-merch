{{-- ADM gallery work album form --}}
@extends('layouts.admin')

@section('title', $galleryItem->exists ? 'Edit Karya Galeri' : 'Tambah Karya Galeri')

@section('content')
<div class="mx-auto max-w-5xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div><p class="text-sm font-bold uppercase tracking-wide text-[#14747b]">Konten / Galeri</p><h1 class="mt-2 text-3xl font-black text-[#17383B]">{{ $galleryItem->exists ? 'Edit karya galeri' : 'Tambah karya galeri' }}</h1><p class="mt-2 text-sm text-[#17383B]/70">Satu karya dapat memiliki sampai 20 foto.</p></div>
        <a href="{{ route('admin.content.gallery.index') }}" class="inline-flex min-h-11 items-center rounded-full border border-[#17383B]/20 bg-white px-5 font-bold text-[#17383B] hover:bg-[#DDF4F1]">Kembali ke daftar</a>
    </header>
    <form method="POST" action="{{ $galleryItem->exists ? route('admin.content.gallery.update', $galleryItem) : route('admin.content.gallery.store') }}" enctype="multipart/form-data" class="space-y-6 rounded-3xl border border-[#17383B]/10 bg-white p-5 shadow-sm sm:p-8">
        @csrf
        @if ($galleryItem->exists) @method('PUT') @endif
        <div class="grid gap-5 sm:grid-cols-2">
            <label class="block text-sm font-bold text-[#17383B]">Judul karya
                <input name="title" value="{{ old('title', $galleryItem->title) }}" required maxlength="180" class="mt-2 block w-full" />
                @error('title')<span class="mt-1 block text-sm font-medium text-red-700">{{ $message }}</span>@enderror
            </label>
            <label class="block text-sm font-bold text-[#17383B]">Kategori <span class="text-red-700">*</span>
                <select name="gallery_category_id" required class="mt-2 block w-full"><option value="">Pilih kategori</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected(old('gallery_category_id', $galleryItem->gallery_category_id) == $category->id)>{{ $category->name }}</option>@endforeach</select>
                <span class="mt-1 block text-xs font-normal text-[#17383B]/65">Kategori aktif menjadi filter karya di halaman publik. <a href="{{ route('admin.content.gallery-categories.index') }}" class="font-bold text-[#124f53] underline">Atur kategori</a></span>
                @error('gallery_category_id')<span class="mt-1 block text-sm font-medium text-red-700">{{ $message }}</span>@enderror
            </label>
            <label class="block text-sm font-bold text-[#17383B] sm:col-span-2">Deskripsi
                <textarea name="description" rows="4" maxlength="5000" class="mt-2 block w-full">{{ old('description', $galleryItem->description) }}</textarea>
                @error('description')<span class="mt-1 block text-sm font-medium text-red-700">{{ $message }}</span>@enderror
            </label>
            <label class="block text-sm font-bold text-[#17383B]">Slug (opsional)
                <input name="slug" value="{{ old('slug', $galleryItem->slug) }}" maxlength="200" class="mt-2 block w-full" />
                @error('slug')<span class="mt-1 block text-sm font-medium text-red-700">{{ $message }}</span>@enderror
            </label>
            <label class="block text-sm font-bold text-[#17383B]">Status
                <select name="status" required class="mt-2 block w-full"><option value="draft" @selected(old('status', $galleryItem->status ?: 'draft') === 'draft')>Draft</option><option value="published" @selected(old('status', $galleryItem->status) === 'published')>Dipublikasikan</option></select>
                <span class="mt-1 block text-xs font-normal text-[#17383B]/65">Karya terbit terlihat di beranda dan halaman galeri publik.</span>
            </label>
            <label class="block text-sm font-bold text-[#17383B]">Urutan tampil
                <input type="number" name="sort_order" min="0" value="{{ old('sort_order', $galleryItem->sort_order ?? 0) }}" class="mt-2 block w-full" />
            </label>
            <label class="block text-sm font-bold text-[#17383B] sm:col-span-2">Tambah foto
                <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple class="mt-2 block w-full" />
                <span class="mt-1 block text-xs font-normal text-[#17383B]/65">JPG, PNG, atau WebP; maksimal 5 MB per foto dan 20 foto per karya.</span>
                @error('photos')<span class="mt-1 block text-sm font-medium text-red-700">{{ $message }}</span>@enderror
                @foreach ($errors->get('photos.*') as $messages) @foreach ($messages as $message)<span class="mt-1 block text-sm font-medium text-red-700">{{ $message }}</span>@endforeach @endforeach
            </label>
        </div>
        @if ($galleryItem->exists && $galleryItem->photos->isNotEmpty())
            <fieldset><legend class="text-sm font-bold text-[#17383B]">Foto tersimpan</legend><div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">@foreach ($galleryItem->photos as $photo)<label class="overflow-hidden rounded-2xl border border-[#17383B]/10 bg-[#F8F8F8] p-3"><img src="{{ $photo->publicUrl() }}" alt="{{ $photo->alt_text }}" class="aspect-square w-full rounded-xl object-cover"><span class="mt-3 flex items-center gap-2 text-sm font-medium"><input type="checkbox" name="remove_photos[]" value="{{ $photo->id }}" class="rounded border-[#17383B]/30 text-[#14747b]"> Hapus foto</span></label>@endforeach</div></fieldset>
        @endif
        <div class="flex flex-wrap gap-3 border-t border-[#17383B]/10 pt-5"><button type="submit" class="inline-flex min-h-12 items-center rounded-full bg-[#17383B] px-6 font-bold text-white hover:bg-[#245358]">Simpan karya</button><a href="{{ route('admin.content.gallery.index') }}" class="inline-flex min-h-12 items-center rounded-full border border-[#17383B]/20 px-6 font-bold text-[#17383B] hover:bg-[#DDF4F1]">Batal</a></div>
    </form>
</div>
@endsection
