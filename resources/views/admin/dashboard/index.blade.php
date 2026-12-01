@extends('layouts.admin')

@section('title', 'Ringkasan')

@section('content')
    <div class="mx-auto max-w-7xl space-y-6 p-4 sm:p-6 lg:p-8">
        <header class="flex flex-wrap items-end justify-between gap-4"><div><p class="text-sm font-bold uppercase tracking-wide text-[#14747b]">YOLOO Merch / Workspace</p><h1 class="mt-2 text-3xl font-black text-[#17383B] sm:text-4xl">Ringkasan usaha</h1><p class="mt-2 text-sm text-[#17383B]/70">Halo, {{ auth()->user()->name }}. Berikut kondisi operasional dan konten saat ini.</p></div><div class="flex flex-wrap gap-2"><a href="{{ route('admin.orders.index',['tab'=>'requests']) }}" class="inline-flex min-h-11 items-center rounded-full border border-[#17383B]/20 bg-white px-5 font-bold text-[#17383B]">{{ $newRequestCount }} request baru</a><a href="{{ route('admin.products.create') }}" class="inline-flex min-h-11 items-center rounded-full bg-[#17383B] px-5 font-bold text-white">Tambah produk</a></div></header>
        @include('admin.dashboard.sections.content-summary')
        @include('admin.dashboard.sections.sales-summary')
    </div>
@endsection
