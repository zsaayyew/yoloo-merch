<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Http\Controllers\Controller;
use App\Models\PricingConfiguration;
use App\Models\Product;
use App\Services\Catalog\CatalogData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PricingConfigurationController extends Controller
{
    /**
     * Display the pricing configurations of every product (PAGE-ADM-004, ADM-FR-006).
     */
    public function index(): View
    {
        $products = Product::query()
            ->with(['category', 'optionGroups.values'])
            ->with(['pricingConfigurations' => fn ($query) => $query->limit(5)])
            ->orderBy('name')
            ->get();

        return view('admin.pricing.index', [
            'products' => $products,
            'priceModels' => CatalogData::PRICE_MODELS,
        ]);
    }

    /**
     * Show the form for creating a new pricing version.
     */
    public function create(Product $product): View
    {
        $product->load(['optionGroups.values']);
        $latest = $product->pricingConfigurations()->first();

        return view('admin.pricing.form', [
            'product' => $product,
            'pricing' => null,
            'priceModels' => CatalogData::PRICE_MODELS,
            'config' => (array) ($latest?->config ?? []),
            'basePrice' => $latest?->base_price,
            'effectiveDate' => now()->toDateString(),
            'version' => ((int) $product->pricingConfigurations()->max('version')) + 1,
        ]);
    }

    /**
     * Store a new pricing version for the given product.
     */
    public function store(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validated($request);

        $product->pricingConfigurations()->create([
            'price_model' => $data['price_model'],
            'status' => $data['status'],
            'effective_date' => $data['effective_date'],
            'version' => ((int) $product->pricingConfigurations()->max('version')) + 1,
            'base_price' => $data['base_price'],
            'config' => $data['config'],
        ]);

        return redirect()
            ->route('admin.pricing.index')
            ->with('status', 'Versi harga baru untuk "'.$product->name.'" berhasil disimpan.');
    }

    /**
     * Show the form for editing the given pricing configuration.
     */
    public function edit(PricingConfiguration $pricing): View
    {
        $pricing->load('product.optionGroups.values');

        return view('admin.pricing.form', [
            'product' => $pricing->product,
            'pricing' => $pricing,
            'priceModels' => CatalogData::PRICE_MODELS,
            'config' => (array) ($pricing->config ?? []),
            'basePrice' => $pricing->base_price,
            'effectiveDate' => $pricing->effective_date?->toDateString(),
            'version' => $pricing->version,
        ]);
    }

    /**
     * Update the given pricing configuration (ADM-FR-006, ADM-EC-005).
     *
     * Form membawa `revision` baris yang sedang diedit. Nilainya selalu naik
     * setiap penyimpanan, sehingga dua admin yang menyimpan pada detik yang
     * sama tetap terdeteksi berkonflik (updated_at bisa identik). Perubahan
     * diterapkan lewat UPDATE bersyarat agar pemeriksaan dan penulisan tetap
     * atomik meski kedua permintaan berjalan benar-benar bersamaan.
     */
    public function update(Request $request, PricingConfiguration $pricing): RedirectResponse
    {
        $request->validate([
            'revision' => ['required', 'integer', 'min:0'],
        ], [
            'revision.required' => 'Penanda versi data tidak terbaca. Muat ulang halaman lalu simpan kembali.',
            'revision.integer' => 'Penanda versi data tidak valid. Muat ulang halaman lalu simpan kembali.',
            'revision.min' => 'Penanda versi data tidak valid. Muat ulang halaman lalu simpan kembali.',
        ]);

        $data = $this->validated($request);
        $expectedRevision = (int) $request->input('revision');

        $updated = PricingConfiguration::query()
            ->whereKey($pricing->getKey())
            ->where('revision', $expectedRevision)
            ->update([
                'price_model' => $data['price_model'],
                'status' => $data['status'],
                'effective_date' => $data['effective_date'],
                'base_price' => $data['base_price'],
                'config' => json_encode($data['config']),
                'revision' => $expectedRevision + 1,
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            return redirect()
                ->route('admin.pricing.edit', $pricing)
                ->with('error', 'Konfigurasi harga ini sudah diubah admin lain sejak form dibuka. Data terbaru sudah dimuat; periksa kembali lalu simpan perubahan Anda.');
        }

        $pricing->refresh();

        return redirect()
            ->route('admin.pricing.index')
            ->with('status', 'Konfigurasi harga versi '.$pricing->version.' berhasil diperbarui.');
    }

    /**
     * Toggle the status of the given pricing configuration (ADM-FR-006, ADM-EC-005).
     *
     * Daftar harga juga membawa `revision` baris yang sedang dilihat, sehingga
     * admin yang menekan tombol status setelah admin lain mengubah baris yang
     * sama tidak menimpa perubahan terbaru secara diam-diam.
     */
    public function toggle(Request $request, PricingConfiguration $pricing): RedirectResponse
    {
        $request->validate([
            'revision' => ['required', 'integer', 'min:0'],
        ], [
            'revision.required' => 'Penanda versi data tidak terbaca. Muat ulang halaman lalu coba lagi.',
            'revision.integer' => 'Penanda versi data tidak valid. Muat ulang halaman lalu coba lagi.',
            'revision.min' => 'Penanda versi data tidak valid. Muat ulang halaman lalu coba lagi.',
        ]);

        $expectedRevision = (int) $request->input('revision');
        $isActive = $pricing->status === PricingConfiguration::STATUS_ACTIVE;

        $updated = PricingConfiguration::query()
            ->whereKey($pricing->getKey())
            ->where('revision', $expectedRevision)
            ->update([
                'status' => $isActive ? PricingConfiguration::STATUS_INACTIVE : PricingConfiguration::STATUS_ACTIVE,
                'revision' => $expectedRevision + 1,
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            return redirect()
                ->route('admin.pricing.index')
                ->with('error', 'Status konfigurasi harga ini sudah diubah admin lain sejak daftar dimuat. Data terbaru sudah ditampilkan; periksa kembali lalu ubah statusnya.');
        }

        return redirect()
            ->route('admin.pricing.index')
            ->with('status', $isActive
                ? 'Konfigurasi harga dinonaktifkan.'
                : 'Konfigurasi harga diaktifkan.');
    }

    /**
     * Validate the pricing payload and build the calculator config.
     *
     * @return array{price_model: string, status: string, effective_date: string, base_price: int, config: array<string, mixed>}
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'price_model' => ['required', 'string', 'in:'.implode(',', array_keys(CatalogData::PRICE_MODELS))],
            'status' => ['required', 'in:active,inactive'],
            'effective_date' => ['required', 'date'],
            'base_price' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'minimum_quantity' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'maximum_quantity' => ['nullable', 'integer', 'min:1', 'max:1000000', 'gte:minimum_quantity'],
            'extra_fee' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'minimum_total' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'tiers' => ['nullable', 'array', 'max:10'],
            'tiers.*.min' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'tiers.*.max' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'tiers.*.discount_per_unit' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'surcharges' => ['nullable', 'array'],
            'surcharges.*' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'matrix' => ['nullable', 'array', 'max:10'],
            'matrix.*.ids' => ['nullable', 'array'],
            'matrix.*.ids.*' => ['integer', 'exists:option_values,id'],
            'matrix.*.additional_price' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
        ]);

        $tiers = collect($data['tiers'] ?? [])
            ->filter(fn ($row) => filled($row['min'] ?? null))
            ->map(fn ($row) => [
                'min' => (int) $row['min'],
                'max' => filled($row['max'] ?? null) ? (int) $row['max'] : null,
                'discount_per_unit' => (int) ($row['discount_per_unit'] ?? 0),
            ])
            ->values()
            ->all();

        $surcharges = collect($data['surcharges'] ?? [])
            ->filter(fn ($value) => filled($value))
            ->map(fn ($value) => (int) $value)
            ->all();

        $matrix = collect($data['matrix'] ?? [])
            ->filter(fn ($row) => filled($row['additional_price'] ?? null) && filled($row['ids'] ?? null))
            ->map(fn ($row) => [
                'option_value_ids' => array_values(array_map('intval', $row['ids'])),
                'additional_price' => (int) $row['additional_price'],
            ])
            ->values()
            ->all();

        $config = array_filter([
            'minimum_quantity' => filled($data['minimum_quantity'] ?? null) ? (int) $data['minimum_quantity'] : null,
            'maximum_quantity' => filled($data['maximum_quantity'] ?? null) ? (int) $data['maximum_quantity'] : null,
            'extra_fee' => filled($data['extra_fee'] ?? null) ? (int) $data['extra_fee'] : null,
            'minimum_total' => filled($data['minimum_total'] ?? null) ? (int) $data['minimum_total'] : null,
            'quantity_tiers' => $tiers,
            'option_surcharges' => $surcharges,
            'matrix' => $matrix,
        ], fn ($value) => $value !== null && $value !== []);

        return [
            'price_model' => $data['price_model'],
            'status' => $data['status'],
            'effective_date' => $data['effective_date'],
            'base_price' => (int) $data['base_price'],
            'config' => $config,
        ];
    }
}
