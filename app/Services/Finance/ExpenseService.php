<?php

declare(strict_types=1);

namespace App\Services\Finance;

use App\Enums\ExpenseType;
use App\Models\Expense;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * PRD-05 FIN | FIN-FR-012 - Pencatatan pengeluaran.
 *
 * Total SELALU dihitung ulang di server dari rincian item (pembelian bahan); angka dari browser
 * hanya tampilan. Semua perubahan memakai transaksi dan tercatat di audit log.
 */
class ExpenseService
{
    public function __construct(private readonly ?AuditLogger $auditLogger = null)
    {
    }

    /**
     * @param  array<string, mixed>  $data  Hasil validasi ExpenseRequest.
     * @return array{items: array<int, array<string, mixed>>|null, total: int}
     *
     * @throws FinanceRuleException
     */
    public function normalize(ExpenseType $type, array $data): array
    {
        if ($type === ExpenseType::Operating) {
            $total = (int) ($data['total_amount'] ?? 0);

            if ($total <= 0) {
                throw new FinanceRuleException('Nominal pengeluaran harus lebih dari nol.');
            }

            return ['items' => null, 'total' => $total];
        }

        $items = [];
        $total = 0;

        foreach ($data['items'] ?? [] as $row) {
            $quantity = (float) $row['quantity'];
            $unitPrice = (int) $row['unit_price'];
            $subtotal = (int) round($quantity * $unitPrice);

            $items[] = [
                'name' => trim((string) $row['name']),
                'quantity' => $quantity,
                'unit' => filled($row['unit'] ?? null) ? trim((string) $row['unit']) : null,
                'unit_price' => $unitPrice,
                'subtotal' => $subtotal,
            ];
            $total += $subtotal;
        }

        if ($items === [] || $total <= 0) {
            throw new FinanceRuleException('Total pembelian bahan harus lebih dari nol.');
        }

        return ['items' => $items, 'total' => $total];
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws FinanceRuleException
     */
    public function create(array $data, User $actor): Expense
    {
        return DB::transaction(function () use ($data, $actor): Expense {
            $type = ExpenseType::from($data['type']);
            $normalized = $this->normalize($type, $data);

            $expense = Expense::create([
                'expense_category_id' => $data['expense_category_id'],
                'type' => $type,
                'expense_date' => $data['expense_date'],
                'title' => trim((string) $data['title']),
                'supplier' => filled($data['supplier'] ?? null) ? trim((string) $data['supplier']) : null,
                'items' => $normalized['items'],
                'total_amount' => $normalized['total'],
                'notes' => $data['notes'] ?? null,
                'created_by_user_id' => $actor->getKey(),
            ]);

            $this->audit()->log('expense.created', $expense, null, [
                'total_amount' => ['old' => null, 'new' => $normalized['total']],
            ]);

            return $expense;
        });
    }

    /**
     * Jenis pengeluaran tidak berubah setelah dibuat.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws FinanceRuleException
     */
    public function update(Expense $expense, array $data, User $actor): Expense
    {
        return DB::transaction(function () use ($expense, $data, $actor): Expense {
            $locked = Expense::query()->whereKey($expense->getKey())->lockForUpdate()->firstOrFail();
            $normalized = $this->normalize($locked->type, $data);

            $locked->fill([
                'expense_category_id' => $data['expense_category_id'],
                'expense_date' => $data['expense_date'],
                'title' => trim((string) $data['title']),
                'supplier' => filled($data['supplier'] ?? null) ? trim((string) $data['supplier']) : null,
                'items' => $normalized['items'],
                'total_amount' => $normalized['total'],
                'notes' => $data['notes'] ?? null,
            ]);

            $changes = [];
            foreach ($locked->getDirty() as $field => $new) {
                if ($field === 'updated_at') {
                    continue;
                }

                $old = $locked->getOriginal($field);
                $changes[$field] = $field === 'items'
                    ? ['old' => 'rincian lama', 'new' => 'rincian baru']
                    : ['old' => $old instanceof \DateTimeInterface ? $old->format('Y-m-d') : $old, 'new' => $new];
            }

            $locked->save();

            if ($changes !== []) {
                $this->audit()->log('expense.updated', $locked, null, $changes);
            }

            return $locked;
        });
    }

    /**
     * Hapus (soft delete) dengan alasan wajib. Wewenang Owner dicek di policy.
     *
     * @throws FinanceRuleException
     */
    public function delete(Expense $expense, ?string $reason, User $actor): void
    {
        if ($reason === null || trim($reason) === '') {
            throw new FinanceRuleException('Alasan penghapusan wajib diisi.');
        }

        DB::transaction(function () use ($expense, $reason, $actor): void {
            $locked = Expense::query()->whereKey($expense->getKey())->lockForUpdate()->firstOrFail();

            $locked->forceFill([
                'deletion_reason' => trim($reason),
                'deleted_by_user_id' => $actor->getKey(),
            ])->save();

            $locked->delete();

            $this->audit()->log('expense.deleted', $locked, trim($reason), [
                'total_amount' => ['old' => $locked->total_amount, 'new' => null],
            ]);
        });
    }

    private function audit(): AuditLogger
    {
        return $this->auditLogger ?? app(AuditLogger::class);
    }
}
