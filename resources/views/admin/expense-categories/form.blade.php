@extends('layouts.admin')

@section('title', $category->exists?'Edit kategori biaya':'Kategori biaya baru')

@section('content')
    <header><p class="text-sm font-bold uppercase tracking-wide text-[#14747b]">Keuangan / Kategori</p><h1 class="mt-2 text-3xl font-black text-[#17383B]">{{ $category->exists?'Edit kategori':'Kategori biaya baru' }}</h1></header>
    <form method="POST" action="{{ $category->exists?route('admin.expense-categories.update',$category):route('admin.expense-categories.store') }}" class="mt-6 max-w-xl space-y-5 rounded-3xl border border-[#17383B]/10 bg-white p-6 shadow-sm">@csrf @if($category->exists) @method('PUT') @endif
        <label class="block text-sm font-bold">Nama kategori<input name="name" required maxlength="100" value="{{ old('name',$category->name) }}" class="mt-1 min-h-12 w-full rounded-xl border border-[#17383B]/20 px-4"><x-input-error :messages="$errors->get('name')" class="mt-2" /></label>
        <label class="block text-sm font-bold">Jenis<select name="kind" required class="mt-1 min-h-12 w-full rounded-xl border border-[#17383B]/20 px-4"><option value="material" @selected(old('kind',$category->kind)==='material')>Pembelian bahan</option><option value="operational" @selected(old('kind',$category->kind)==='operational')>Operasional</option></select></label>
        @if($category->exists)<input type="hidden" name="is_active" value="0"><label class="flex items-center gap-3 text-sm font-semibold"><input type="checkbox" name="is_active" value="1" @checked(old('is_active',$category->is_active))>Kategori aktif</label>@endif
        <div class="flex gap-3 border-t border-[#17383B]/10 pt-5"><button class="min-h-11 rounded-full bg-[#17383B] px-5 font-bold text-white">Simpan kategori</button><a href="{{ route('admin.expense-categories.index') }}" class="inline-flex min-h-11 items-center rounded-full border border-[#17383B]/20 px-5 font-bold">Batal</a></div>
    </form>
@endsection
