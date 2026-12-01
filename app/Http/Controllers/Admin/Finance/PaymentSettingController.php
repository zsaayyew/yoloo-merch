<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Finance\PaymentSettingRequest;
use App\Models\PaymentMethodConfiguration;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * PRD-05 FIN - Pengaturan QRIS (FIN-FR-020).
 * Owner dan Admin boleh melihat; hanya Owner yang boleh mengubah (diatur policy).
 */
class PaymentSettingController extends Controller
{
    public function show(): View
    {
        Gate::authorize('viewAny', PaymentMethodConfiguration::class);
        $configuration = PaymentMethodConfiguration::query()->where('method_code', 'qris')->first()
            ?? new PaymentMethodConfiguration(['method_code' => 'qris', 'is_active' => true]);

        return view('admin.payment-settings.show', compact('configuration'));
    }

    public function update(PaymentSettingRequest $request, AuditLogger $audit): RedirectResponse
    {
        $configuration = PaymentMethodConfiguration::query()->where('method_code', 'qris')->first()
            ?? new PaymentMethodConfiguration(['method_code' => 'qris']);
        Gate::authorize($configuration->exists ? 'update' : 'create', $configuration->exists ? $configuration : PaymentMethodConfiguration::class);

        $old = $configuration->only(['qris_identifier', 'media_path', 'instruction_text', 'is_active']);
        $newPath = $configuration->media_path;
        $uploadedPath = $request->file('qris_image')?->store('qris', 'local');

        if ($uploadedPath) $newPath = $uploadedPath;
        elseif ($request->boolean('remove_image')) $newPath = null;

        $identifier = trim((string) $request->validated('qris_identifier')) ?: null;
        if ($request->boolean('is_active') && ! $identifier && ! $newPath) {
            return back()->withInput()->withErrors(['qris_identifier' => 'Masukkan identitas QRIS atau unggah gambar QRIS.']);
        }

        try {
            DB::transaction(function () use ($configuration, $request, $audit, $old, $identifier, $newPath): void {
                $configuration->fill([
                    'method_code' => 'qris',
                    'qris_identifier' => $identifier,
                    'media_path' => $newPath,
                    'instruction_text' => trim($request->validated('instruction_text')),
                    'is_active' => $request->boolean('is_active'),
                    'updated_by_user_id' => $request->user()->id,
                ])->save();

                $audit->log('payment_settings.updated', $configuration, null, [
                    'qris_identifier' => ['old' => $old['qris_identifier'] ?? null, 'new' => $identifier],
                    'media_path' => ['old' => $old['media_path'] ?? null, 'new' => $newPath],
                    'instruction_text' => ['old' => $old['instruction_text'] ?? null, 'new' => $configuration->instruction_text],
                    'is_active' => ['old' => $old['is_active'] ?? null, 'new' => $configuration->is_active],
                ]);
            });
        } catch (\Throwable $exception) {
            if ($uploadedPath) Storage::disk('local')->delete($uploadedPath);
            report($exception);
            return back()->withInput()->with('error', 'Pengaturan QRIS gagal disimpan. Konfigurasi sebelumnya tetap digunakan.');
        }

        if (($old['media_path'] ?? null) && $old['media_path'] !== $newPath) Storage::disk('local')->delete($old['media_path']);

        return back()->with('success', 'Instruksi QRIS berhasil diperbarui. Admin dapat melihat konfigurasi aktif tanpa mengubahnya.');
    }

    public function image(): StreamedResponse
    {
        $configuration = PaymentMethodConfiguration::query()->where('method_code', 'qris')->firstOrFail();
        abort_unless($configuration->media_path && Storage::disk('local')->exists($configuration->media_path), 404);

        return Storage::disk('local')->response($configuration->media_path);
    }
}
