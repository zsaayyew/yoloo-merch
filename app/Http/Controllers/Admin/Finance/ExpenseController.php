<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Enums\ExpenseType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExpenseRequest;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Services\Finance\ExpenseService;
use App\Services\Finance\FinanceRuleException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** PRD-05 FIN - Pengeluaran: daftar, tambah, ubah, hapus (FIN-FR-012). */
class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Expense::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', Rule::enum(ExpenseType::class)],
            'category' => ['nullable', 'integer', 'exists:expense_categories,id'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $search = trim((string) ($filters['q'] ?? ''));
        $like = '%'.addcslashes($search, '\\%_').'%';

        $query = Expense::query()
            ->with('category')
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('supplier', 'like', $like)))
            ->when($filters['type'] ?? null, fn ($q, $v) => $q->where('type', $v))
            ->when($filters['category'] ?? null, fn ($q, $v) => $q->where('expense_category_id', $v))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('expense_date', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('expense_date', '<=', $v));

        $total = (int) (clone $query)->sum('total_amount');

        $expenses = $query
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.expenses.index', [
            'expenses' => $expenses,
            'filters' => $filters,
            'total' => $total,
            'categories' => ExpenseCategory::query()->orderBy('type')->orderBy('name')->get(),
            'types' => ExpenseType::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Expense::class);

        $type = ExpenseType::tryFrom((string) $request->query('type')) ?? ExpenseType::MaterialPurchase;

        return view('admin.expenses.form', [
            'expense' => new Expense(['type' => $type, 'expense_date' => now()]),
            'categories' => ExpenseCategory::query()->where('is_active', true)->orderBy('name')->get(),
            'types' => ExpenseType::cases(),
        ]);
    }

    public function store(ExpenseRequest $request, ExpenseService $expenses): RedirectResponse
    {
        Gate::authorize('create', Expense::class);

        try {
            $expenses->create($request->validated(), $request->user());
        } catch (FinanceRuleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.expenses.index')->with('success', 'Pengeluaran berhasil dicatat.');
    }

    public function edit(Expense $expense): View
    {
        Gate::authorize('update', $expense);

        return view('admin.expenses.form', [
            'expense' => $expense,
            'categories' => ExpenseCategory::query()
                ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $expense->expense_category_id))
                ->orderBy('name')
                ->get(),
            'types' => ExpenseType::cases(),
        ]);
    }

    public function update(ExpenseRequest $request, Expense $expense, ExpenseService $expenses): RedirectResponse
    {
        Gate::authorize('update', $expense);

        try {
            $expenses->update($expense, $request->validated(), $request->user());
        } catch (FinanceRuleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.expenses.index')->with('success', 'Pengeluaran berhasil diperbarui.');
    }

    public function destroy(Request $request, Expense $expense, ExpenseService $expenses): RedirectResponse
    {
        Gate::authorize('delete', $expense);

        $data = $request->validate(
            ['reason' => ['required', 'string', 'max:1000']],
            ['reason.required' => 'Alasan penghapusan wajib diisi.'],
        );

        try {
            $expenses->delete($expense, $data['reason'], $request->user());
        } catch (FinanceRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.expenses.index')->with('success', 'Pengeluaran dihapus.');
    }
}
