<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Catalog\PricingConfigurationRequest;
use App\Models\PricingConfiguration;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PricingConfigurationController extends Controller
{
    public function index(): View
    {
        return view('admin.pricing.index', [
            'products' => Product::with(['pricingConfigurations' => fn ($query) => $query
                ->where('status', 'active')
                ->where('effective_date', '<=', today())
                ->orderByDesc('effective_date')
                ->orderByDesc('version')
                ->orderByDesc('id')])->orderBy('name')->paginate(20),
        ]);
    }

    public function edit(Product $product): View|RedirectResponse
    {
        if ($product->price_model === 'quotation') {
            return redirect()->route('admin.products.edit', $product)->with('status', 'Produk ini memakai model minta penawaran dan tidak membutuhkan tarif otomatis.');
        }

        $configuration = $product->pricingConfigurations()->where('status', 'active')->where('effective_date', '<=', today())
            ->orderByDesc('effective_date')->orderByDesc('version')->orderByDesc('id')->first();
        $product->load(['optionGroups.values']);
        $optionValues = $product->optionGroups->flatMap(fn ($group) => $group->values
            ->where('is_active', true)
            ->map(fn ($value) => ['id' => $value->id, 'group' => $group->name, 'label' => $value->label]))->values();

        return view('admin.pricing.edit', compact('product', 'configuration', 'optionValues'));
    }

    public function update(PricingConfigurationRequest $request, Product $product): RedirectResponse
    {
        abort_if($product->price_model === 'quotation', 422, 'Produk minta penawaran tidak memiliki tarif otomatis.');
        $data = $request->validated();
        $config = array_filter([
            'minimum_quantity' => isset($data['minimum_quantity']) ? (int) $data['minimum_quantity'] : null,
            'maximum_quantity' => isset($data['maximum_quantity']) ? (int) $data['maximum_quantity'] : null,
            'extra_fee' => isset($data['extra_fee']) ? (int) $data['extra_fee'] : null,
            'minimum_total' => isset($data['minimum_total']) ? (int) $data['minimum_total'] : null,
            'quantity_tiers' => $this->decode($data['quantity_tiers'] ?? null),
            'option_surcharges' => $this->decode($data['option_surcharges'] ?? null),
            'matrix' => $this->decode($data['matrix'] ?? null),
        ], fn ($value) => $value !== null && $value !== []);

        DB::transaction(function () use ($product, $data, $config) {
            $version = (int) $product->pricingConfigurations()->max('version') + 1;
            $product->update(['price_model' => $data['price_model']]);
            $product->pricingConfigurations()->create([
                'price_model' => $data['price_model'],
                'status' => 'active',
                'effective_date' => $data['effective_date'],
                'version' => $version,
                'base_price' => $data['base_price'],
                'config' => $config,
            ]);
        });

        return redirect()->route('admin.pricing.index')->with('success', 'Tarif baru disimpan sebagai versi historis dan akan berlaku pada tanggal yang ditentukan.');
    }

    private function decode(?string $value): ?array
    {
        if (! filled($value)) return null;
        $decoded = json_decode($value, true);
        if (! is_array($decoded)) abort(422, 'Format konfigurasi JSON tidak valid.');
        return $decoded;
    }
}
