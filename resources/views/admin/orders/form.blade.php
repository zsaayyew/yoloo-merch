@extends('layouts.admin')

@section('title', $order->exists ? 'Edit Transaksi' : 'Transaksi Manual')

@section('content')
    @php
        $formItems = old('items');
        if ($formItems === null) {
            $formItems = $order->exists
                ? $order->items->map(fn ($item) => ['order_item_id' => $item->id, 'product_id' => $item->product_id, 'name' => $item->product_name_snapshot, 'description' => $item->description, 'quantity' => $item->quantity, 'unit_price' => $item->unit_price])->all()
                : [[]];
        }
    @endphp
    <div class="mx-auto max-w-5xl space-y-6 p-4 sm:p-6 lg:p-8">
        <header class="flex flex-wrap items-end justify-between gap-4"><div><p class="text-sm font-bold uppercase tracking-wide text-[#14747b]">Order / Transaksi</p><h1 class="mt-2 text-3xl font-black text-[#17383B]">{{ $order->exists ? 'Edit transaksi' : 'Buat transaksi manual' }}</h1><p class="mt-2 max-w-2xl text-sm leading-6 text-[#17383B]/70">@if($order->exists)Perbarui item dan tetapkan harga final setelah meninjau pesanan. Sistem menghitung ulang total dan menjaga saldo pembayaran.@else Catat pesanan dari WhatsApp, Instagram, atau pembelian langsung. Harga final diisi sesuai kesepakatan; sistem menghitung total dari item.@endif</p></div><a href="{{ route('admin.orders.index') }}" class="inline-flex min-h-11 items-center rounded-full border border-[#17383B]/20 bg-white px-5 font-bold text-[#17383B]">Kembali ke order</a></header>

        @if($errors->any())<section class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-900" role="alert"><h2 class="font-bold">Periksa kembali data berikut</h2><ul class="mt-2 list-inside list-disc space-y-1">@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></section>@endif

        <form id="manual-order-form" method="POST" action="{{ $order->exists ? route('admin.orders.update',$order) : route('admin.orders.store') }}" class="space-y-5">@csrf @if($order->exists) @method('PUT') @endif
            <section class="rounded-3xl border border-[#17383B]/10 bg-white p-5 shadow-sm sm:p-7"><div class="flex items-start justify-between gap-4"><div><h2 class="text-xl font-black text-[#17383B]">1. Pelanggan</h2><p class="mt-1 text-sm text-[#17383B]/65">Nomor WhatsApp menjadi kunci untuk mencegah pelanggan tercatat ganda.</p></div><a href="{{ route('admin.customers.create') }}" target="_blank" rel="noopener" class="text-sm font-bold text-[#124f53] underline">Kelola pelanggan</a></div>
                <div class="mt-5 grid gap-5 md:grid-cols-2"><label class="text-sm font-bold text-[#17383B]">Pilih pelanggan yang sudah terdaftar<select id="customer_id" name="customer_id" class="mt-1 min-h-12 w-full rounded-xl border border-[#17383B]/20 bg-white px-4"><option value="">Pelanggan baru</option>@foreach($customers as $customer)<option value="{{ $customer->id }}" data-customer-name="{{ $customer->name }}" @selected((string)old('customer_id',$order->customer_id)===(string)$customer->id)>{{ $customer->name }} · {{ $customer->whatsapp_number }}</option>@endforeach</select>@error('customer_id')<span class="mt-1 block text-sm font-normal text-red-700">{{ $message }}</span>@enderror</label><label class="text-sm font-bold text-[#17383B]">Kanal order<select name="channel" required class="mt-1 min-h-12 w-full rounded-xl border border-[#17383B]/20 bg-white px-4"><option value="whatsapp" @selected(old('channel',$order->channel?->value ?? 'whatsapp')==='whatsapp')>WhatsApp</option><option value="instagram" @selected(old('channel',$order->channel?->value ?? '')==='instagram')>Instagram</option><option value="walk_in" @selected(old('channel',$order->channel?->value ?? '')==='walk_in')>Pembelian langsung</option></select></label>
                    <label class="text-sm font-bold text-[#17383B]">Tanggal transaksi<input type="datetime-local" name="ordered_at" required value="{{ old('ordered_at',$order->ordered_at?->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i')) }}" class="mt-1 min-h-12 w-full rounded-xl border border-[#17383B]/20 px-4"></label>
                </div>
                <label class="mt-5 block text-sm font-bold text-[#17383B]">Nama pada order<input id="customer_name_snapshot" name="customer_name_snapshot" value="{{ old('customer_name_snapshot', $order->customer_name_snapshot ?? $order->customer?->name) }}" required maxlength="100" autocomplete="name" placeholder="Nama yang diberikan untuk transaksi ini" class="mt-1 min-h-11 w-full rounded-xl border border-[#17383B]/20 bg-white px-3"><span class="mt-1 block font-normal text-xs text-[#17383B]/60">Nama ini disimpan pada transaksi, sehingga riwayat order tetap akurat meski data pelanggan diperbarui.</span>@error('customer_name_snapshot')<span class="mt-1 block text-sm font-normal text-red-700">{{ $message }}</span>@enderror</label>
                <fieldset id="new-customer-fields" class="mt-5 rounded-2xl bg-[#F7FAF9] p-4"><legend class="px-2 text-sm font-bold text-[#17383B]">Kontak pelanggan baru</legend><p class="mb-4 text-xs text-[#17383B]/60">Isi nomor kontak jika pelanggan belum terdaftar.</p><div class="grid gap-4 md:grid-cols-2"><label class="text-sm font-bold">Nomor WhatsApp<input name="whatsapp_number" type="tel" value="{{ old('whatsapp_number') }}" maxlength="30" placeholder="08xx atau +628xx" class="mt-1 min-h-11 w-full rounded-xl border border-[#17383B]/20 bg-white px-3"></label><label class="text-sm font-bold">Email (opsional)<input name="email" type="email" value="{{ old('email') }}" maxlength="180" class="mt-1 min-h-11 w-full rounded-xl border border-[#17383B]/20 bg-white px-3"></label></div></fieldset>
            </section>

            <section class="rounded-3xl border border-[#17383B]/10 bg-white p-5 shadow-sm sm:p-7"><div class="flex flex-wrap items-end justify-between gap-3"><div><h2 class="text-xl font-black text-[#17383B]">2. Item transaksi</h2><p class="mt-1 text-sm text-[#17383B]/65">Pilih produk katalog bila sesuai atau tulis nama item custom. Harga satuan dicatat sebagai harga final.</p></div><button id="add-order-item" type="button" class="min-h-10 rounded-full border border-[#17383B]/20 px-4 text-sm font-bold text-[#17383B] hover:bg-[#DDF4F1]">Tambah item <span aria-hidden="true">+</span></button></div>
                <div id="order-items" class="mt-5 space-y-4">
                    @foreach($formItems as $index=>$item)
                        <article data-order-item class="relative rounded-2xl border border-[#17383B]/10 bg-[#FAFCFB] p-4 sm:p-5"><input type="hidden" name="items[{{ $index }}][order_item_id]" value="{{ $item['order_item_id'] ?? '' }}"><div class="mb-4 flex items-center justify-between"><h3 class="text-sm font-black text-[#17383B]">Item <span data-item-number>{{ $loop->iteration }}</span></h3><button type="button" data-remove-item class="rounded-lg px-3 py-1 text-sm font-bold text-red-700 hover:bg-red-50">Hapus item</button></div><div class="grid gap-4 md:grid-cols-2"><label class="text-sm font-bold">Produk katalog (opsional)<select name="items[{{ $index }}][product_id]" data-product-select data-selected-product-id="{{ $item['product_id'] ?? '' }}" class="mt-1 min-h-11 w-full rounded-xl border border-[#17383B]/20 bg-white px-3"><option value="">Item custom / tidak dari katalog</option>@foreach($products as $product)<option value="{{ $product->id }}" data-product-name="{{ $product->name }}" @selected((string)($item['product_id'] ?? '')===(string)$product->id)>{{ $product->name }}</option>@endforeach</select></label><label class="text-sm font-bold">Nama item<input name="items[{{ $index }}][name]" data-item-name value="{{ $item['name'] ?? '' }}" maxlength="180" class="mt-1 min-h-11 w-full rounded-xl border border-[#17383B]/20 bg-white px-3"></label><label class="text-sm font-bold md:col-span-2">Spesifikasi / keterangan<textarea name="items[{{ $index }}][description]" rows="2" maxlength="2000" class="mt-1 w-full rounded-xl border border-[#17383B]/20 bg-white px-3 py-2">{{ $item['description'] ?? '' }}</textarea></label><label class="text-sm font-bold">Kuantitas<input name="items[{{ $index }}][quantity]" data-quantity type="number" min="1" step="1" required value="{{ $item['quantity'] ?? 1 }}" class="mt-1 min-h-11 w-full rounded-xl border border-[#17383B]/20 bg-white px-3"></label><label class="text-sm font-bold">Harga satuan final (Rp)<input name="items[{{ $index }}][unit_price]" data-unit-price type="number" min="0" step="1" required value="{{ $item['unit_price'] ?? '' }}" class="mt-1 min-h-11 w-full rounded-xl border border-[#17383B]/20 bg-white px-3"></label></div><p class="mt-3 text-right text-sm text-[#17383B]/65">Subtotal item: <strong data-line-total>Rp 0</strong></p></article>
                    @endforeach
                </div>
                <template id="order-item-template"><article data-order-item class="relative rounded-2xl border border-[#17383B]/10 bg-[#FAFCFB] p-4 sm:p-5"><div class="mb-4 flex items-center justify-between"><h3 class="text-sm font-black text-[#17383B]">Item <span data-item-number></span></h3><button type="button" data-remove-item class="rounded-lg px-3 py-1 text-sm font-bold text-red-700 hover:bg-red-50">Hapus item</button></div><div class="grid gap-4 md:grid-cols-2"><label class="text-sm font-bold">Produk katalog (opsional)<select name="items[__INDEX__][product_id]" data-product-select data-selected-product-id="" class="mt-1 min-h-11 w-full rounded-xl border border-[#17383B]/20 bg-white px-3"><option value="">Item custom / tidak dari katalog</option>@foreach($products as $product)<option value="{{ $product->id }}" data-product-name="{{ $product->name }}">{{ $product->name }}</option>@endforeach</select></label><label class="text-sm font-bold">Nama item<input name="items[__INDEX__][name]" data-item-name maxlength="180" class="mt-1 min-h-11 w-full rounded-xl border border-[#17383B]/20 bg-white px-3"></label><label class="text-sm font-bold md:col-span-2">Spesifikasi / keterangan<textarea name="items[__INDEX__][description]" rows="2" maxlength="2000" class="mt-1 w-full rounded-xl border border-[#17383B]/20 bg-white px-3 py-2"></textarea></label><label class="text-sm font-bold">Kuantitas<input name="items[__INDEX__][quantity]" data-quantity type="number" min="1" step="1" required value="1" class="mt-1 min-h-11 w-full rounded-xl border border-[#17383B]/20 bg-white px-3"></label><label class="text-sm font-bold">Harga satuan final (Rp)<input name="items[__INDEX__][unit_price]" data-unit-price type="number" min="0" step="1" required class="mt-1 min-h-11 w-full rounded-xl border border-[#17383B]/20 bg-white px-3"></label></div><p class="mt-3 text-right text-sm text-[#17383B]/65">Subtotal item: <strong data-line-total>Rp 0</strong></p></article></template>
            </section>

            <section class="rounded-3xl border border-[#17383B]/10 bg-white p-5 shadow-sm sm:p-7"><h2 class="text-xl font-black text-[#17383B]">3. Total & kesepakatan</h2><div class="mt-5 grid gap-4 sm:grid-cols-2"><label class="text-sm font-bold">Diskon total (Rp)<input name="discount" data-discount type="number" min="0" step="1" required value="{{ old('discount',$order->discount ?? 0) }}" class="mt-1 min-h-11 w-full rounded-xl border border-[#17383B]/20 px-3"></label><label class="text-sm font-bold">Biaya tambahan (Rp)<input name="additional_fee" data-additional-fee type="number" min="0" step="1" required value="{{ old('additional_fee',$order->additional_fee ?? 0) }}" class="mt-1 min-h-11 w-full rounded-xl border border-[#17383B]/20 px-3"></label><label class="text-sm font-bold">DP yang disepakati (opsional)<input name="agreed_dp_amount" type="number" min="0" step="1" value="{{ old('agreed_dp_amount',$order->agreed_dp_amount) }}" class="mt-1 min-h-11 w-full rounded-xl border border-[#17383B]/20 px-3"></label><label class="text-sm font-bold">Ketentuan pembayaran (opsional)<input name="payment_terms_note" maxlength="2000" value="{{ old('payment_terms_note',$order->payment_terms_note) }}" placeholder="Sesuai kesepakatan dengan pelanggan" class="mt-1 min-h-11 w-full rounded-xl border border-[#17383B]/20 px-3"></label><label class="text-sm font-bold sm:col-span-2">Catatan order<textarea name="notes" rows="2" maxlength="3000" class="mt-1 w-full rounded-xl border border-[#17383B]/20 px-3 py-2">{{ old('notes',$order->notes) }}</textarea></label><label class="text-sm font-bold sm:col-span-2">Catatan internal <span class="font-normal text-[#17383B]/60">(hanya terlihat Admin/Owner)</span><textarea name="internal_notes" rows="3" maxlength="5000" class="mt-1 w-full rounded-xl border border-[#17383B]/20 px-3 py-2">{{ old('internal_notes',$order->internal_notes) }}</textarea></label></div><div class="mt-5 flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-[#DDF4F1] p-4"><div><p class="text-sm font-bold text-[#124f53]">Perkiraan total saat ini</p><p id="order-total-preview" class="mt-1 text-2xl font-black text-[#17383B]">Rp 0</p><p class="mt-1 text-xs text-[#17383B]/65">Total akhir dihitung ulang dan divalidasi oleh server.</p></div><div class="flex gap-3"><a href="{{ route('admin.orders.index') }}" class="inline-flex min-h-11 items-center rounded-full border border-[#17383B]/20 bg-white px-5 font-bold text-[#17383B]">Batal</a><button class="min-h-11 rounded-full bg-[#17383B] px-6 font-bold text-white">{{ $order->exists ? 'Simpan perubahan' : 'Simpan transaksi' }}</button></div></div></section>
        </form>
    </div>
@endsection

@push('scripts')
<script>
(() => {
    const customerSelect = document.querySelector('#customer_id');
    const customerFields = document.querySelector('#new-customer-fields');
    const phone = customerFields?.querySelector('[name="whatsapp_number"]');
    const orderCustomerName = document.querySelector('#customer_name_snapshot');
    const rows = document.querySelector('#order-items');
    const template = document.querySelector('#order-item-template');
    const addButton = document.querySelector('#add-order-item');
    const formatter = new Intl.NumberFormat('id-ID');

    const syncCustomer = (updateName = false) => {
        const isNew = !customerSelect?.value;
        customerFields.hidden = !isNew;
        phone.required = isNew;
        if (updateName && !isNew) {
            const selectedName = customerSelect.selectedOptions[0]?.dataset.customerName;
            if (selectedName) orderCustomerName.value = selectedName;
        }
    };
    const refresh = () => {
        const cards = [...rows.querySelectorAll('[data-order-item]')];
        let subtotal = 0;
        cards.forEach((card, index) => {
            card.querySelector('[data-item-number]').textContent = index + 1;
            card.querySelectorAll('[name]').forEach(input => {
                input.name = input.name.replace(/items\[[^\]]+\]/, `items[${index}]`);
            });
            const quantity = Math.max(0, parseInt(card.querySelector('[data-quantity]').value || '0', 10));
            const price = Math.max(0, parseInt(card.querySelector('[data-unit-price]').value || '0', 10));
            const line = quantity * price;
            subtotal += line;
            card.querySelector('[data-line-total]').textContent = `Rp ${formatter.format(line)}`;
            card.querySelector('[data-remove-item]').disabled = cards.length === 1;
            card.querySelector('[data-remove-item]').classList.toggle('opacity-40', cards.length === 1);
        });
        const discount = Math.max(0, parseInt(document.querySelector('[data-discount]').value || '0', 10));
        const fee = Math.max(0, parseInt(document.querySelector('[data-additional-fee]').value || '0', 10));
        document.querySelector('#order-total-preview').textContent = `Rp ${formatter.format(Math.max(0, subtotal - discount + fee))}`;
    };
    customerSelect?.addEventListener('change', () => syncCustomer(true));
    addButton?.addEventListener('click', () => {
        const index = rows.querySelectorAll('[data-order-item]').length;
        rows.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', index));
        refresh();
    });
    rows?.addEventListener('click', (event) => {
        const button = event.target.closest('[data-remove-item]');
        if (button && rows.querySelectorAll('[data-order-item]').length > 1) { button.closest('[data-order-item]').remove(); refresh(); }
    });
    rows?.addEventListener('change', (event) => {
        const select = event.target.closest('[data-product-select]');
        if (select) {
            const option = select.selectedOptions[0];
            const nameInput = select.closest('[data-order-item]').querySelector('[data-item-name]');
            if (option?.dataset.productName && select.dataset.selectedProductId !== option.value) {
                nameInput.value = option.dataset.productName;
            }
            select.dataset.selectedProductId = option?.value || '';
        }
        refresh();
    });
    rows?.addEventListener('input', refresh);
    document.querySelectorAll('[data-discount], [data-additional-fee]').forEach(input => input.addEventListener('input', refresh));
    syncCustomer();
    refresh();
})();
</script>
@endpush
