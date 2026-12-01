@extends('layouts.admin')

@section('title', $user->exists ? 'Edit Akun Admin' : 'Tambah Akun Admin')

@section('content')
    <header><p class="text-sm font-bold uppercase tracking-wide text-[#14747b]">Pengaturan Owner / Akun</p><h1 class="mt-2 text-3xl font-black text-[#17383B]">{{ $user->exists ? 'Edit Akun Admin' : 'Tambah Akun Admin' }}</h1></header>
    <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="mt-6 max-w-2xl space-y-5 rounded-3xl border border-[#17383B]/10 bg-white p-6 shadow-sm sm:p-8">@csrf @if($user->exists) @method('PUT') @endif
        <div><label for="name" class="text-sm font-bold text-[#17383B]">Nama</label><input id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="120" autocomplete="name" class="mt-1 min-h-12 w-full rounded-xl border border-[#17383B]/20 px-4"><x-input-error :messages="$errors->get('name')" class="mt-2" /></div>
        <div><label for="email" class="text-sm font-bold text-[#17383B]">Email login</label><input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required maxlength="255" autocomplete="email" class="mt-1 min-h-12 w-full rounded-xl border border-[#17383B]/20 px-4"><x-input-error :messages="$errors->get('email')" class="mt-2" /></div>
        <div><label for="password" class="text-sm font-bold text-[#17383B]">{{ $user->exists ? 'Password baru (opsional)' : 'Password' }}</label><input id="password" name="password" type="password" {{ $user->exists ? '' : 'required' }} minlength="12" autocomplete="new-password" class="mt-1 min-h-12 w-full rounded-xl border border-[#17383B]/20 px-4"><p class="mt-1 text-xs text-[#17383B]/60">Minimal 12 karakter. Password lama tidak ditampilkan.</p><x-input-error :messages="$errors->get('password')" class="mt-2" /></div>
        @if($user->exists)<input type="hidden" name="is_active" value="0"><label class="flex items-center gap-3 text-sm font-semibold text-[#17383B]"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active)) class="h-4 w-4 rounded border-[#17383B]/30">Akun aktif</label>@endif
        <div class="flex flex-wrap gap-3 border-t border-[#17383B]/10 pt-5"><button class="min-h-12 rounded-full bg-[#17383B] px-6 font-bold text-white">Simpan akun</button><a href="{{ route('admin.users.index') }}" class="inline-flex min-h-12 items-center rounded-full border border-[#17383B]/20 px-6 font-bold text-[#17383B]">Batal</a></div>
    </form>
@endsection
