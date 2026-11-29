{{--
    Form Pengeluaran (FIN-FR-012): tambah / ubah
    Domain  : PRD-05 FIN - Sales, Transaction & Finance (Zhaqtiawan)
    Catatan : Pembelian bahan memakai tabel rincian (tambah/hapus baris, total tampil langsung).
              Total yang tersimpan SELALU dihitung ulang di server (ExpenseService).
              Script "expense-items" ditulis langsung di bawah (tanpa Vite) agar tidak bergantung build.
    Status  : diimplementasikan.
--}}
@extends('layouts.admin')

@php
    use App\Enums\ExpenseType;

    $isEdit = $expense->exists;
    $currentType = old('type', $expense->type?->value ?? ExpenseType::MaterialPurchase->value);
    $rows = old('items', $expense->items ?? []);
    if (empty($rows)) {
        $rows = [['name' => '', 'quantity' => '1', 'unit' => '', 'unit_price' => '']];
    }
@endphp

@section('title', $isEdit ? 'Ubah Pengeluaran' : 'Catat Pengeluaran')

@section('content')
    @use('Illuminate\Support\Js')

    <div class="mb-4">
        <a href="{{ route('admin.expenses.index') }}" class="text-sm text-gray-500 hover:text-gray-800">&larr; Kembali</a>
        <h1 class="mt-1 text-xl font-semibold text-gray-900">{{ $isEdit ? 'Ubah Pengeluaran' : 'Catat Pengeluaran' }}</h1>
    </div>

    @if (session('error'))
        <p class="mb-4 rounded-lg bg-red-50 px-4 py-2 text-sm text-red-800" role="alert">{{ session('error') }}</p>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-lg bg-red-50 px-4 py-2 text-sm text-red-800" role="alert">
            <p class="font-medium">Pengeluaran belum tersimpan:</p>
            <ul class="mt-1 list-disc pl-5">
                @foreach (array_unique($errors->all()) as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="expense-form" method="POST"
        action="{{ $isEdit ? route('admin.expenses.update', $expense) : route('admin.expenses.store') }}"
        class="max-w-4xl space-y-4 rounded-xl border border-gray-200 bg-white p-6">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        {{-- Jenis --}}
        <div>
            <span class="mb-1 block text-sm font-medium text-gray-700">Jenis pengeluaran</span>
            @if ($isEdit)
                <input type="hidden" name="type" value="{{ $currentType }}">
                <p class="text-sm font-medium text-gray-900">{{ ExpenseType::from($currentType)->label() }}</p>
                <p class="text-xs text-gray-500">Jenis tidak dapat diubah setelah dicatat.</p>
            @else
                <div class="flex flex-wrap gap-4">
                    @foreach ($types as $type)
                        <label class="inline-flex items-center gap-2 text-sm text-gray-800">
                            <input type="radio" name="type" value="{{ $type->value }}" @checked($currentType === $type->value)>
                            {{ $type->label() }}
                        </label>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="expense_date" class="mb-1 block text-sm font-medium text-gray-700">Tanggal <span class="text-red-600">*</span></label>
                <input type="date" id="expense_date" name="expense_date" required max="{{ now()->format('Y-m-d') }}"
                    value="{{ old('expense_date', $expense->expense_date?->format('Y-m-d')) }}"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label for="expense_category_id" class="mb-1 block text-sm font-medium text-gray-700">Kategori <span class="text-red-600">*</span></label>
                <select id="expense_category_id" name="expense_category_id" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                    <option value="">Pilih kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" data-type="{{ $category->type->value }}"
                            @selected((string) old('expense_category_id', $expense->expense_category_id) === (string) $category->id)>
                            {{ $category->name }}{{ $category->is_active ? '' : ' (nonaktif)' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2">
                <label for="title" class="mb-1 block text-sm font-medium text-gray-700">Judul <span class="text-red-600">*</span></label>
                <input type="text" id="title" name="title" required maxlength="150" value="{{ old('title', $expense->title) }}"
                    placeholder="Contoh: Belanja kain katun bulan November"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>

            <div class="sm:col-span-2">
                <label for="supplier" class="mb-1 block text-sm font-medium text-gray-700">Pemasok / toko</label>
                <input type="text" id="supplier" name="supplier" maxlength="100" value="{{ old('supplier', $expense->supplier) }}"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>
        </div>

        {{-- Pembelian bahan: rincian item --}}
        <div data-section="material_purchase" class="space-y-2">
            <h2 class="text-sm font-semibold text-gray-800">Rincian bahan</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="text-left text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="py-1 pr-2">Bahan</th>
                            <th class="py-1 pr-2">Jumlah</th>
                            <th class="py-1 pr-2">Satuan</th>
                            <th class="py-1 pr-2">Harga satuan (Rp)</th>
                            <th class="py-1 pr-2 text-right">Subtotal</th>
                            <th class="py-1"></th>
                        </tr>
                    </thead>
                    <tbody data-items-body></tbody>
                </table>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <button type="button" data-add-item class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50">+ Tambah bahan</button>
                <p class="text-sm text-gray-700">Total: <strong data-items-total>Rp0</strong></p>
            </div>
            <p class="text-xs text-gray-500">Total akhir dihitung ulang oleh sistem saat disimpan.</p>
        </div>

        {{-- Biaya operasional: nominal langsung --}}
        <div data-section="operating">
            <label for="total_amount" class="mb-1 block text-sm font-medium text-gray-700">Nominal (Rupiah) <span class="text-red-600">*</span></label>
            <input type="text" id="total_amount" name="total_amount" inputmode="numeric" value="{{ old('total_amount', $expense->type === ExpenseType::Operating ? $expense->total_amount : '') }}"
                placeholder="500000" class="w-full max-w-xs rounded-lg border border-gray-300 px-3 py-2 text-sm">
        </div>

        <div>
            <label for="notes" class="mb-1 block text-sm font-medium text-gray-700">Catatan</label>
            <textarea id="notes" name="notes" rows="3" maxlength="2000"
                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">{{ old('notes', $expense->notes) }}</textarea>
        </div>

        <div class="flex gap-2 pt-2">
            <button type="submit" class="rounded-lg bg-gray-900 px-5 py-2 text-sm font-medium text-white hover:bg-gray-700">Simpan</button>
            <a href="{{ route('admin.expenses.index') }}" class="rounded-lg border border-gray-300 px-5 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Batal</a>
        </div>
    </form>

    <script>
        (function () {
            var form = document.getElementById('expense-form');
            if (!form) { return; }

            var initialItems = {{ Js::from($rows) }};
            var body = form.querySelector('[data-items-body]');
            var totalEl = form.querySelector('[data-items-total]');
            var categorySelect = form.querySelector('#expense_category_id');
            var fmt = new Intl.NumberFormat('id-ID');
            var inputClass = 'w-full rounded-lg border border-gray-300 px-2 py-1 text-sm';

            function currentType() {
                var checked = form.querySelector('input[name="type"]:checked');
                if (checked) { return checked.value; }
                var hidden = form.querySelector('input[type="hidden"][name="type"]');
                return hidden ? hidden.value : 'material_purchase';
            }

            function toNumber(value) { return parseFloat(String(value).replace(',', '.')) || 0; }
            function toInt(value) { return parseInt(String(value).replace(/\D+/g, ''), 10) || 0; }

            function reindex() {
                Array.prototype.forEach.call(body.querySelectorAll('tr'), function (tr, i) {
                    Array.prototype.forEach.call(tr.querySelectorAll('[data-f]'), function (input) {
                        input.name = 'items[' + i + '][' + input.getAttribute('data-f') + ']';
                    });
                });
            }

            function recalc() {
                var total = 0;
                Array.prototype.forEach.call(body.querySelectorAll('tr'), function (tr) {
                    var qty = toNumber(tr.querySelector('[data-f="quantity"]').value);
                    var price = toInt(tr.querySelector('[data-f="unit_price"]').value);
                    var sub = Math.round(qty * price);
                    tr.querySelector('[data-sub]').textContent = 'Rp' + fmt.format(sub);
                    total += sub;
                });
                totalEl.textContent = 'Rp' + fmt.format(total);
            }

            function cell(field, placeholder, value, extra) {
                var td = document.createElement('td');
                td.className = 'py-1 pr-2 align-top';
                var input = document.createElement('input');
                input.type = 'text';
                input.className = inputClass;
                input.setAttribute('data-f', field);
                input.placeholder = placeholder;
                input.value = value == null ? '' : value;
                if (extra) { extra(input); }
                input.addEventListener('input', recalc);
                td.appendChild(input);
                return td;
            }

            function addRow(data) {
                var tr = document.createElement('tr');
                tr.appendChild(cell('name', 'Nama bahan', data.name, function (i) { i.maxLength = 150; }));
                tr.appendChild(cell('quantity', '1', data.quantity, function (i) { i.setAttribute('inputmode', 'decimal'); }));
                tr.appendChild(cell('unit', 'meter', data.unit, function (i) { i.maxLength = 20; }));
                tr.appendChild(cell('unit_price', '25000', data.unit_price, function (i) { i.setAttribute('inputmode', 'numeric'); }));

                var sub = document.createElement('td');
                sub.className = 'py-1 pr-2 text-right align-top';
                var span = document.createElement('span');
                span.setAttribute('data-sub', '');
                span.textContent = 'Rp0';
                sub.appendChild(span);
                tr.appendChild(sub);

                var actions = document.createElement('td');
                actions.className = 'py-1 align-top';
                var remove = document.createElement('button');
                remove.type = 'button';
                remove.textContent = 'Hapus';
                remove.className = 'text-sm text-red-700 hover:underline';
                remove.addEventListener('click', function () {
                    if (body.querySelectorAll('tr').length > 1) {
                        tr.remove();
                        reindex();
                        recalc();
                    }
                });
                actions.appendChild(remove);
                tr.appendChild(actions);

                body.appendChild(tr);
                reindex();
                recalc();
            }

            function applyType() {
                var type = currentType();

                Array.prototype.forEach.call(form.querySelectorAll('[data-section]'), function (section) {
                    var on = section.getAttribute('data-section') === type;
                    section.classList.toggle('hidden', !on);
                    // Isian di bagian yang disembunyikan dinonaktifkan agar tidak ikut terkirim.
                    Array.prototype.forEach.call(section.querySelectorAll('input, select, textarea, button'), function (el) {
                        el.disabled = !on;
                    });
                });

                Array.prototype.forEach.call(categorySelect.options, function (option) {
                    if (!option.value) { return; }
                    var ok = option.getAttribute('data-type') === type;
                    option.hidden = !ok;
                    option.disabled = !ok;
                });

                var selected = categorySelect.options[categorySelect.selectedIndex];
                if (selected && selected.value && selected.disabled) { categorySelect.value = ''; }
            }

            initialItems.forEach(function (row) { addRow(row || {}); });

            form.querySelector('[data-add-item]').addEventListener('click', function () {
                addRow({ name: '', quantity: '1', unit: '', unit_price: '' });
            });

            Array.prototype.forEach.call(form.querySelectorAll('input[name="type"]'), function (radio) {
                radio.addEventListener('change', applyType);
            });

            applyType();
        })();
    </script>
@endsection
