<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Enums\ExpenseType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Finance\ExpenseRequest;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/** PRD-05 FIN - Pengeluaran: daftar, tambah, ubah, hapus (FIN-FR-012). */
class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from'],
            'expense_category_id' => ['nullable', 'integer', 'exists:expense_categories,id'],
            'supplier' => ['nullable', 'string', 'max:150'], 'q' => ['nullable', 'string', 'max:100'],
        ]);
        $query = Expense::query()->with('category')->whereNull('archived_at')
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('expense_date', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('expense_date', '<=', $v))
            ->when($filters['expense_category_id'] ?? null, fn ($q, $v) => $q->where('expense_category_id', $v))
            ->when($filters['supplier'] ?? null, fn ($q, $v) => $q->where('supplier', 'like', '%'.addcslashes($v, '%_\\').'%'))
            ->when($filters['q'] ?? null, fn ($q, $v) => $q->where('item_name', 'like', '%'.addcslashes($v, '%_\\').'%'));
        $total = (int) (clone $query)->sum('total_amount');

        return view('admin.expenses.index', [
            'expenses' => $query->orderByDesc('expense_date')->orderByDesc('id')->paginate(20)->withQueryString(),
            'categories' => ExpenseCategory::where('is_active', true)->orderBy('name')->get(),
            'filters' => $filters,
            'filteredTotal' => $total,
        ]);
    }

    public function create(): View
    {
        return view('admin.expenses.form', ['expense' => new Expense(['kind' => 'material', 'quantity' => 1]), 'categories' => ExpenseCategory::where('is_active', true)->orderBy('name')->get()]);
    }

    public function store(ExpenseRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $path = $request->file('receipt')?->store('expense-receipts', 'local');
        if ($request->hasFile('receipt') && ! $path) return back()->withInput()->with('error', 'Lampiran nota gagal disimpan.');

        try {
            Expense::create($this->attributes($data, $path, $request->user()->id));
        } catch (Throwable $exception) {
            if ($path) Storage::disk('local')->delete($path);
            report($exception);
            return back()->withInput()->with('error', 'Catatan pengeluaran gagal disimpan.');
        }

        return redirect()->route('admin.expenses.index')->with('success', 'Catatan pengeluaran berhasil disimpan.');
    }

    public function edit(Expense $expense): View
    {
        abort_if($expense->archived_at, 404);

        return view('admin.expenses.form', ['expense' => $expense, 'categories' => ExpenseCategory::where('is_active', true)->orWhereKey($expense->expense_category_id)->orderBy('name')->get()]);
    }

    public function update(ExpenseRequest $request, Expense $expense): RedirectResponse
    {
        abort_if($expense->archived_at, 404);
        $data = $request->validated();
        $oldPath = $expense->receipt_path;
        $newPath = $request->file('receipt')?->store('expense-receipts', 'local');
        if ($request->hasFile('receipt') && ! $newPath) return back()->withInput()->with('error', 'Lampiran nota gagal disimpan.');
        if (! $newPath) $newPath = $request->boolean('remove_receipt') ? null : $oldPath;

        try {
            $expense->update($this->attributes($data, $newPath, $expense->created_by_user_id));
        } catch (Throwable $exception) {
            if ($newPath && $newPath !== $oldPath) Storage::disk('local')->delete($newPath);
            report($exception);
            return back()->withInput()->with('error', 'Perubahan pengeluaran gagal disimpan.');
        }

        if ($oldPath && $oldPath !== $newPath) Storage::disk('local')->delete($oldPath);

        return redirect()->route('admin.expenses.index')->with('success', 'Catatan pengeluaran diperbarui.');
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        if (! $expense->archived_at) $expense->update(['archived_at' => now()]);

        return redirect()->route('admin.expenses.index')->with('success', 'Catatan diarsipkan; laporan dan histori tetap terhubung.');
    }

    public function receipt(Expense $expense): StreamedResponse
    {
        $path = str_replace('\\', '/', (string) $expense->receipt_path);
        abort_unless(str_starts_with($path, 'expense-receipts/') && ! str_contains($path, '../'), 404);
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path);
    }

    private function attributes(array $data, ?string $receiptPath, ?int $actorId): array
    {
        $quantityHundredths = (int) round((float) $data['quantity'] * 100);
        $scaledTotal = $quantityHundredths * (int) $data['unit_price'];
        $total = intdiv($scaledTotal + 50, 100);

        return [
            'expense_date' => $data['expense_date'], 'kind' => $data['kind'],
            'expense_category_id' => $data['expense_category_id'], 'item_name' => trim($data['item_name']),
            'quantity' => $data['quantity'], 'unit_price' => (int) $data['unit_price'],
            'total_amount' => $total, 'supplier' => $data['supplier'] ?? null,
            'notes' => $data['notes'] ?? null, 'receipt_path' => $receiptPath,
            'created_by_user_id' => $actorId,
        ];
    }
}
