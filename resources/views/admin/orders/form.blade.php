{{--
    PAGE-FIN-003 - Form Transaksi Manual
    Domain  : PRD-05 FIN - Sales, Transaction & Finance (Zhaqtiawan)
    Catatan : Variabel dari ManualOrderController::create: $customers, $channels,
              $selectedCustomerId, $initialItems. Total di layar hanya perkiraan; angka resmi dihitung
              ulang di server oleh TransactionCalculator. JavaScript inline agar tidak bergantung pada build.
              Item katalog belum didukung di form ini (hanya item custom).
    Status  : diimplementasikan (FIN-FR-005).
--}}
@extends('layouts.admin')

@section('title', 'Transaksi Manual')

@section('content')
    <div class="max-w-4xl space-y-6">
        <div>
            <a href="{{ route('admin.orders.index') }}" class="text-sm text-gray-500 hover:text-gray-800">&larr; Kembali ke daftar</a>
            <h1 class="mt-1 text-xl font-semibold text-gray-900">Transaksi Manual</h1>
            <p class="mt-1 text-sm text-gray-600">Untuk pesanan dari WhatsApp, Instagram, atau langsung di toko.</p>
        </div>

        @if (session('error'))
            <p class="rounded-lg bg-red-50 px-4 py-2 text-sm text-red-800" role="alert">{{ session('error') }}</p>
        @endif

        @if ($errors->any())
            <ul class="list-disc space-y-1 rounded-lg bg-red-50 px-8 py-2 text-sm text-red-800" role="alert">
                @foreach (array_unique($errors->all()) as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        @endif

        <form method="POST" action="{{ route('admin.orders.store') }}" class="space-y-6">
            @csrf

            <section class="rounded-xl border border-gray-200 bg-white p-4">
                <h2 class="text-base font-semibold text-gray-900">Pelanggan dan kanal</h2>
                <div class="mt-3 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="customer_id" class="mb-1 block text-sm font-medium text-gray-700">Pelanggan <span class="text-red-600">*</span></label>
                        <select id="customer_id" name="customer_id" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                            <option value="">Pilih pelanggan</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}" @selected((string) old('customer_id', $selectedCustomerId) === (string) $customer->id)>
                                    {{ $customer->name }} ({{ $customer->whatsapp_number }})
                                </option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-gray-500">
                            Belum terdaftar?
                            <a href="{{ route('admin.customers.create') }}" class="underline">Tambah pelanggan baru</a>
                            lalu kembali ke halaman ini. Pelanggan nonaktif tidak muncul di daftar.
                        </p>
                    </div>

                    <div>
                        <label for="channel" class="mb-1 block text-sm font-medium text-gray-700">Kanal <span class="text-red-600">*</span></label>
                        <select id="channel" name="channel" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                            @foreach ($channels as $value => $label)
                                <option value="{{ $value }}" @selected(old('channel') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </section>

            <section class="rounded-xl border border-gray-200 bg-white p-4">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-base font-semibold text-gray-900">Item</h2>
                    <button type="button" id="add-item" class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm font-medium text-gray-900 hover:bg-gray-50">
                        Tambah Item
                    </button>
                </div>
                <div id="items-container" class="mt-3 space-y-3" data-initial="{{ json_encode($initialItems) }}"></div>
            </section>

            <section class="rounded-xl border border-gray-200 bg-white p-4">
                <h2 class="text-base font-semibold text-gray-900">Diskon, biaya, dan pembayaran</h2>
                <div class="mt-3 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="discount" class="mb-1 block text-sm font-medium text-gray-700">Diskon (Rupiah)</label>
                        <input type="number" id="discount" name="discount" min="0" step="1" value="{{ old('discount', 0) }}"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="additional_fee" class="mb-1 block text-sm font-medium text-gray-700">Biaya tambahan (Rupiah)</label>
                        <input type="number" id="additional_fee" name="additional_fee" min="0" step="1" value="{{ old('additional_fee', 0) }}"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="agreed_dp_amount" class="mb-1 block text-sm font-medium text-gray-700">DP yang disepakati (opsional)</label>
                        <input type="number" id="agreed_dp_amount" name="agreed_dp_amount" min="1" step="1" value="{{ old('agreed_dp_amount') }}"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="payment_terms_note" class="mb-1 block text-sm font-medium text-gray-700">Catatan pembayaran (opsional)</label>
                        <input type="text" id="payment_terms_note" name="payment_terms_note" maxlength="500" value="{{ old('payment_terms_note') }}"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="notes" class="mb-1 block text-sm font-medium text-gray-700">Catatan internal (opsional)</label>
                        <textarea id="notes" name="notes" rows="2" maxlength="1000"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">{{ old('notes') }}</textarea>
                    </div>
                </div>

                <dl class="mt-4 grid gap-2 rounded-lg bg-gray-50 p-3 text-sm sm:grid-cols-2">
                    <div class="flex justify-between sm:block"><dt class="text-gray-500">Subtotal (perkiraan)</dt><dd id="sum-subtotal" class="font-medium text-gray-900">Rp0</dd></div>
                    <div class="flex justify-between sm:block"><dt class="text-gray-500">Total (perkiraan)</dt><dd id="sum-total" class="font-semibold text-gray-900">Rp0</dd></div>
                </dl>
                <p id="sum-warning" hidden class="mt-2 text-sm text-red-700">Diskon melebihi subtotal. Transaksi akan ditolak.</p>
                <p class="mt-2 text-xs text-gray-500">Total resmi dihitung ulang oleh sistem saat disimpan.</p>
            </section>

            <div class="flex items-center gap-3">
                <button type="submit" class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">Simpan Transaksi</button>
                <a href="{{ route('admin.orders.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Batal</a>
            </div>
        </form>
    </div>

    <script>
        (function () {
            var container = document.getElementById('items-container');
            var addButton = document.getElementById('add-item');
            var discountInput = document.getElementById('discount');
            var feeInput = document.getElementById('additional_fee');
            var subtotalEl = document.getElementById('sum-subtotal');
            var totalEl = document.getElementById('sum-total');
            var warningEl = document.getElementById('sum-warning');
            var rows = JSON.parse(container.getAttribute('data-initial'));

            function toInt(value) {
                var n = parseInt(value, 10);
                return isNaN(n) ? 0 : n;
            }

            function rupiah(n) {
                return 'Rp' + n.toLocaleString('id-ID');
            }

            function updateTotals() {
                var subtotal = 0;
                rows.forEach(function (row) {
                    subtotal += toInt(row.quantity) * toInt(row.unit_price);
                });
                var discount = toInt(discountInput.value);
                var fee = toInt(feeInput.value);
                subtotalEl.textContent = rupiah(subtotal);
                totalEl.textContent = rupiah(Math.max(0, subtotal - discount + fee));
                warningEl.hidden = discount <= subtotal;
            }

            function makeField(index, key, labelText, type, extra) {
                var wrap = document.createElement('div');
                var id = 'item-' + index + '-' + key;

                var label = document.createElement('label');
                label.className = 'mb-1 block text-xs font-medium text-gray-700';
                label.setAttribute('for', id);
                label.textContent = labelText;

                var input = document.createElement('input');
                input.type = type;
                input.id = id;
                input.name = 'items[' + index + '][' + key + ']';
                input.value = rows[index][key] === null || rows[index][key] === undefined ? '' : rows[index][key];
                input.className = 'w-full rounded-lg border border-gray-300 px-3 py-2 text-sm';
                Object.keys(extra || {}).forEach(function (attr) {
                    input.setAttribute(attr, extra[attr]);
                });
                input.addEventListener('input', function () {
                    rows[index][key] = input.value;
                    updateTotals();
                });

                wrap.appendChild(label);
                wrap.appendChild(input);

                return wrap;
            }

            function render() {
                container.replaceChildren();

                rows.forEach(function (row, index) {
                    var card = document.createElement('div');
                    card.className = 'grid gap-3 rounded-lg border border-gray-200 bg-gray-50 p-3 sm:grid-cols-6';

                    var name = makeField(index, 'name', 'Nama item *', 'text', { maxlength: '255', required: 'required' });
                    name.className = 'sm:col-span-3';
                    var qty = makeField(index, 'quantity', 'Kuantitas *', 'number', { min: '1', step: '1', required: 'required' });
                    qty.className = 'sm:col-span-1';
                    var price = makeField(index, 'unit_price', 'Harga satuan (Rp) *', 'number', { min: '0', step: '1', required: 'required' });
                    price.className = 'sm:col-span-2';
                    var desc = makeField(index, 'description', 'Deskripsi (opsional)', 'text', { maxlength: '1000' });
                    desc.className = 'sm:col-span-5';

                    var remove = document.createElement('button');
                    remove.type = 'button';
                    remove.textContent = 'Hapus item';
                    remove.className = 'self-end rounded-lg border border-red-200 px-3 py-2 text-sm text-red-700 hover:bg-red-50 disabled:opacity-40';
                    remove.disabled = rows.length === 1;
                    remove.addEventListener('click', function () {
                        rows.splice(index, 1);
                        render();
                    });

                    card.appendChild(name);
                    card.appendChild(qty);
                    card.appendChild(price);
                    card.appendChild(desc);
                    card.appendChild(remove);
                    container.appendChild(card);
                });

                updateTotals();
            }

            addButton.addEventListener('click', function () {
                rows.push({ name: '', quantity: 1, unit_price: 0, description: '' });
                render();
            });
            discountInput.addEventListener('input', updateTotals);
            feeInput.addEventListener('input', updateTotals);

            render();
        })();
    </script>
@endsection
