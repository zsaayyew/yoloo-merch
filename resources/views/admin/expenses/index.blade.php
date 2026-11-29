{{--
    Daftar Pengeluaran (FIN-FR-012)
    Domain  : PRD-05 FIN - Sales, Transaction & Finance (Zhaqtiawan)
    Catatan : Route /admin/expenses. Hapus hanya Owner, dengan alasan.
    Status  : diimplementasikan.
--}}
@extends('layouts.admin')

@section('title', 'Pengeluaran')

@section('content')
    @use('App\Support\Money')

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl font-semibold text-gray-900">Pengeluaran</h1>
        <div class="flex gap-2">
            <a href="{{ route('admin.expense-categories.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Kategori</a>
            <a href="{{ route('admin.expenses.create') }}" class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">Catat Pengeluaran</a>
        </div>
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

    <form method="GET" action="{{ route('admin.expenses.index') }}"
        class="mb-4 grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-6">
        <div class="lg:col-span-2">
            <label for="q" class="mb-1 block text-xs font-medium text-gray-600">Cari</label>
            <input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Judul atau pemasok"
                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label for="type" class="mb-1 block text-xs font-medium text-gray-600">Jenis</label>
            <select id="type" name="type" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                <option value="">Semua</option>
                @foreach ($types as $type)
                    <option value="{{ $type->value }}" @selected(($filters['type'] ?? '') === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="category" class="mb-1 block text-xs font-medium text-gray-600">Kategori</label>
            <select id="category" name="category" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                <option value="">Semua</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) ($filters['category'] ?? '') === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="from" class="mb-1 block text-xs font-medium text-gray-600">Dari tanggal</label>
            <input type="date" id="from" name="from" value="{{ $filters['from'] ?? '' }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label for="to" class="mb-1 block text-xs font-medium text-gray-600">Sampai tanggal</label>
            <input type="date" id="to" name="to" value="{{ $filters['to'] ?? '' }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
        </div>
        <div class="flex items-end gap-2 lg:col-span-6">
            <button type="submit" class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">Terapkan</button>
            <a href="{{ route('admin.expenses.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Reset</a>
        </div>
    </form>

    <div class="mb-3 rounded-xl border border-gray-200 bg-white p-4">
        <div class="text-xs uppercase text-gray-500">Total pengeluaran (sesuai filter)</div>
        <div class="mt-1 text-2xl font-semibold text-gray-900">{{ Money::format($total) }}</div>
    </div>

    <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
                <tr>
                    <th class="px-4 py-3">Tanggal</th>
                    <th class="px-4 py-3">Judul</th>
                    <th class="px-4 py-3">Jenis</th>
                    <th class="px-4 py-3">Kategori</th>
                    <th class="px-4 py-3">Pemasok</th>
                    <th class="px-4 py-3 text-right">Total</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($expenses as $expense)
                    <tr class="align-top hover:bg-gray-50">
                        <td class="whitespace-nowrap px-4 py-3 text-gray-700">{{ $expense->expense_date->format('d/m/Y') }}</td>
                        <td class="px-4 py-3 font-medium text-gray-900">{{ $expense->title }}</td>
                        <td class="px-4 py-3 text-gray-700">{{ $expense->type->label() }}</td>
                        <td class="px-4 py-3 text-gray-700">{{ $expense->category?->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-gray-700">{{ $expense->supplier ?? '-' }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right text-gray-900">{{ Money::format($expense->total_amount) }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.expenses.edit', $expense) }}" class="font-medium text-blue-700 hover:underline">Ubah</a>

                            @can('delete', $expense)
                                <details class="mt-2 text-left">
                                    <summary class="cursor-pointer text-right text-red-700 hover:underline">Hapus</summary>
                                    <form method="POST" action="{{ route('admin.expenses.destroy', $expense) }}" class="mt-2 space-y-2 rounded-lg border border-red-200 bg-red-50 p-3"
                                        onsubmit="return confirm('Hapus pengeluaran ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <label for="reason-{{ $expense->id }}" class="block text-xs font-medium text-red-800">Alasan penghapusan (wajib)</label>
                                        <input type="text" id="reason-{{ $expense->id }}" name="reason" required maxlength="1000"
                                            class="w-full rounded-lg border border-red-300 px-2 py-1 text-sm">
                                        <button type="submit" class="rounded-lg bg-red-700 px-3 py-1 text-sm font-medium text-white hover:bg-red-600">Hapus</button>
                                    </form>
                                </details>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center text-gray-500">Belum ada pengeluaran yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $expenses->links() }}</div>
@endsection
