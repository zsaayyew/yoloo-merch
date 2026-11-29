{{--
    Kategori Pengeluaran (FIN-FR-012)
    Domain  : PRD-05 FIN - Sales, Transaction & Finance (Zhaqtiawan)
    Catatan : Route /admin/expense-categories. Kategori tidak dihapus, hanya dinonaktifkan.
              Jenis kategori terkunci setelah dipakai pengeluaran.
    Status  : diimplementasikan.
--}}
@extends('layouts.admin')

@section('title', 'Kategori Pengeluaran')

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.expenses.index') }}" class="text-sm text-gray-500 hover:text-gray-800">&larr; Kembali ke pengeluaran</a>
        <h1 class="mt-1 text-xl font-semibold text-gray-900">Kategori Pengeluaran</h1>
    </div>

    @if (session('success'))
        <p class="mb-4 rounded-lg bg-green-50 px-4 py-2 text-sm text-green-800" role="status">{{ session('success') }}</p>
    @endif
    @if (session('error'))
        <p class="mb-4 rounded-lg bg-red-50 px-4 py-2 text-sm text-red-800" role="alert">{{ session('error') }}</p>
    @endif
    @if ($errors->any())
        <p class="mb-4 rounded-lg bg-red-50 px-4 py-2 text-sm text-red-800" role="alert">{{ $errors->first() }}</p>
    @endif

    <form method="POST" action="{{ route('admin.expense-categories.store') }}"
        class="mb-4 grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-white p-4 sm:grid-cols-4">
        @csrf
        <div class="sm:col-span-2">
            <label for="new-name" class="mb-1 block text-xs font-medium text-gray-600">Nama kategori baru</label>
            <input type="text" id="new-name" name="name" required maxlength="100" value="{{ old('name') }}"
                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label for="new-type" class="mb-1 block text-xs font-medium text-gray-600">Jenis</label>
            <select id="new-type" name="type" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                @foreach ($types as $type)
                    <option value="{{ $type->value }}" @selected(old('type') === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end gap-3">
            <input type="hidden" name="is_active" value="1">
            <button type="submit" class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">Tambah</button>
        </div>
    </form>

    <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
                <tr>
                    <th class="px-4 py-3">Nama</th>
                    <th class="px-4 py-3">Jenis</th>
                    <th class="px-4 py-3 text-right">Dipakai</th>
                    <th class="px-4 py-3">Aktif</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($categories as $category)
                    @php $formId = 'cat-'.$category->id; @endphp
                    <tr>
                        <td class="px-4 py-2">
                            <input type="text" name="name" form="{{ $formId }}" value="{{ $category->name }}" required maxlength="100"
                                class="w-full rounded-lg border border-gray-300 px-2 py-1 text-sm">
                        </td>
                        <td class="px-4 py-2">
                            <select name="type" form="{{ $formId }}" class="rounded-lg border border-gray-300 px-2 py-1 text-sm">
                                @foreach ($types as $type)
                                    <option value="{{ $type->value }}" @selected($category->type === $type)>{{ $type->label() }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td class="px-4 py-2 text-right text-gray-700">{{ $category->expenses_count }}</td>
                        <td class="px-4 py-2">
                            <input type="hidden" name="is_active" form="{{ $formId }}" value="0">
                            <input type="checkbox" name="is_active" form="{{ $formId }}" value="1" @checked($category->is_active) class="rounded border-gray-300">
                        </td>
                        <td class="px-4 py-2 text-right">
                            <form id="{{ $formId }}" method="POST" action="{{ route('admin.expense-categories.update', $category) }}" class="inline">
                                @csrf
                                @method('PUT')
                                <button type="submit" class="font-medium text-blue-700 hover:underline">Simpan</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-gray-500">Belum ada kategori. Jalankan seeder atau tambahkan di atas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
