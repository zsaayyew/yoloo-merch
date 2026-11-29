<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateQrisSettingRequest;
use App\Models\PaymentMethodConfiguration;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * PRD-05 FIN - Pengaturan QRIS (FIN-FR-020).
 * Owner dan Admin boleh melihat; hanya Owner yang boleh mengubah (diatur policy).
 */
class PaymentSettingController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', PaymentMethodConfiguration::class);

        $config = PaymentMethodConfiguration::qris()->load('updatedBy');

        return view('admin.payment-settings.index', [
            'config' => $config,
            'canEdit' => $request->user()->can('update', $config),
        ]);
    }

    public function update(UpdateQrisSettingRequest $request, AuditLogger $audit): RedirectResponse
    {
        $config = PaymentMethodConfiguration::qris();

        $oldPath = $config->qr_image_path;
        $newPath = $oldPath;

        if ($request->hasFile('qr_image')) {
            $newPath = $request->file('qr_image')->store('payment-settings', 'public');
        } elseif ($request->boolean('remove_image')) {
            $newPath = null;
        }

        try {
            DB::transaction(function () use ($request, $config, $newPath, $audit) {
                $config->fill(Arr::only($request->validated(), [
                    'label', 'is_active', 'account_name', 'account_identifier', 'instructions',
                ]));
                $config->qr_image_path = $newPath;
                $config->updated_by_user_id = $request->user()->getKey();

                $changes = $this->changes($config);
                $config->save();

                if ($changes !== []) {
                    $audit->log('payment_setting.qris_updated', $config, null, $changes);
                }
            });
        } catch (\Throwable $e) {
            // Gagal menyimpan: buang gambar baru supaya tidak menjadi file yatim.
            if ($newPath !== null && $newPath !== $oldPath) {
                Storage::disk('public')->delete($newPath);
            }

            throw $e;
        }

        // Berhasil: buang gambar lama yang sudah tidak dipakai.
        if ($oldPath !== null && $oldPath !== $newPath) {
            Storage::disk('public')->delete($oldPath);
        }

        return redirect()
            ->route('admin.payment-settings.index')
            ->with('success', 'Pengaturan QRIS berhasil disimpan.');
    }

    /** Ringkasan perubahan untuk audit log (isi gambar tidak dicatat, hanya ada/tidaknya). */
    private function changes(PaymentMethodConfiguration $config): array
    {
        $changes = [];

        foreach ($config->getDirty() as $field => $new) {
            if (in_array($field, ['updated_by_user_id', 'updated_at'], true)) {
                continue;
            }

            $old = $config->getOriginal($field);

            if ($field === 'qr_image_path') {
                $changes['qr_image'] = [
                    'old' => $old ? 'ada' : 'tidak ada',
                    'new' => $new ? 'ada' : 'tidak ada',
                ];

                continue;
            }

            $changes[$field] = ['old' => $old, 'new' => $new];
        }

        return $changes;
    }
}
