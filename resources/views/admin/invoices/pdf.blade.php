<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 34px 38px; }
        body { font-family: DejaVu Sans, sans-serif; color: #17383b; font-size: 11px; line-height: 1.55; }
        h1 { font-size: 24px; margin: 0; letter-spacing: .03em; }
        h2 { font-size: 12px; margin: 24px 0 8px; text-transform: uppercase; letter-spacing: .08em; }
        .muted { color: #587174; }
        .row { width: 100%; margin-bottom: 22px; }
        .col { width: 50%; vertical-align: top; }
        .right { text-align: right; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th { background: #e8f6f3; text-align: left; color: #17383b; }
        th, td { padding: 8px 7px; border-bottom: 1px solid #d6e1df; vertical-align: top; }
        .money { text-align: right; white-space: nowrap; }
        .totals { width: 54%; margin-left: auto; }
        .totals td { border: 0; padding: 4px 7px; }
        .grand { font-size: 14px; font-weight: bold; border-top: 1px solid #17383b !important; }
        .note { margin-top: 24px; padding: 12px; background: #f2f8f7; }
    </style>
</head>
<body>
    <table class="row"><tr><td class="col"><h1>{{ $snapshot['business']['name'] ?? 'YOLOO Merch' }}</h1><div class="muted">{{ $snapshot['business']['address'] ?? '' }}</div><div class="muted">{{ $snapshot['business']['whatsapp'] ?? '' }} · {{ $snapshot['business']['email'] ?? '' }}</div></td><td class="col right"><h1>INVOICE</h1><strong>{{ $snapshot['invoice']['number'] ?? '' }}</strong><div class="muted">Tanggal: {{ \Illuminate\Support\Carbon::parse($snapshot['invoice']['issued_at'] ?? now())->format('d/m/Y') }}</div>@if(!empty($snapshot['invoice']['due_at']))<div class="muted">Jatuh tempo: {{ \Illuminate\Support\Carbon::parse($snapshot['invoice']['due_at'])->format('d/m/Y') }}</div>@endif<div class="muted">Order: {{ $snapshot['invoice']['order_code'] ?? '' }}</div></td></tr></table>
    <h2>Tagihan kepada</h2><div><strong>{{ $snapshot['customer']['name'] ?? 'Pelanggan' }}</strong></div><div class="muted">{{ $snapshot['customer']['whatsapp'] ?? '' }}</div><div class="muted">{{ $snapshot['customer']['email'] ?? '' }}</div>
    @if(!empty($snapshot['invoice']['revises_invoice']))<p class="muted">Revisi dari invoice {{ $snapshot['invoice']['revises_invoice'] }}</p>@endif
    <h2>Rincian produk</h2>
    <table><thead><tr><th>Produk / spesifikasi</th><th class="money">Jumlah</th><th class="money">Harga satuan</th><th class="money">Subtotal</th></tr></thead><tbody>@foreach(($snapshot['items'] ?? []) as $item)<tr><td><strong>{{ $item['name'] }}</strong>@if(!empty($item['description']))<div class="muted">{{ $item['description'] }}</div>@endif</td><td class="money">{{ $item['quantity'] }}</td><td class="money">Rp {{ number_format((int)$item['unit_price'], 0, ',', '.') }}</td><td class="money">Rp {{ number_format((int)$item['subtotal'], 0, ',', '.') }}</td></tr>@endforeach</tbody></table>
    <table class="totals"><tbody><tr><td>Subtotal</td><td class="money">Rp {{ number_format((int)($snapshot['totals']['subtotal'] ?? 0), 0, ',', '.') }}</td></tr><tr><td>Diskon</td><td class="money">− Rp {{ number_format((int)($snapshot['totals']['discount'] ?? 0), 0, ',', '.') }}</td></tr><tr><td>Biaya tambahan</td><td class="money">Rp {{ number_format((int)($snapshot['totals']['additional_fee'] ?? 0), 0, ',', '.') }}</td></tr><tr class="grand"><td>Total tagihan</td><td class="money">Rp {{ number_format((int)($snapshot['totals']['total'] ?? 0), 0, ',', '.') }}</td></tr><tr><td>Pembayaran valid</td><td class="money">Rp {{ number_format((int)($snapshot['totals']['valid_payments'] ?? 0), 0, ',', '.') }}</td></tr><tr><td>Refund selesai</td><td class="money">− Rp {{ number_format((int)($snapshot['totals']['completed_refunds'] ?? 0), 0, ',', '.') }}</td></tr><tr><td>Pembayaran bersih</td><td class="money">Rp {{ number_format((int)($snapshot['totals']['net_payment'] ?? 0), 0, ',', '.') }}</td></tr><tr class="grand"><td>Sisa tagihan</td><td class="money">Rp {{ number_format((int)($snapshot['totals']['remaining'] ?? 0), 0, ',', '.') }}</td></tr></tbody></table>
    @if(!empty($snapshot['invoice']['terms']))<div class="note"><strong>Ketentuan</strong><br>{{ $snapshot['invoice']['terms'] }}</div>@endif
    <p class="muted" style="margin-top: 28px;">Dokumen ini diterbitkan oleh YOLOO Merch. Konfirmasi pembayaran dilakukan secara manual.</p>
</body>
</html>
