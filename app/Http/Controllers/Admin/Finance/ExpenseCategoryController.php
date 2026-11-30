<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Enums\ExpenseType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Finance\ExpenseCategoryRequest;
use App\Models\ExpenseCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** PRD-05 FIN - Kategori pengeluaran (FIN-FR-012). Tidak ada hapus; kategori dinonaktifkan. */
class ExpenseCategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.expense-categories.index', [
            'categories' => ExpenseCategory::query()->withCount('expenses')->orderBy('kind')->orderBy('name')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.expense-categories.form', ['category' => new ExpenseCategory(['kind' => 'material', 'is_active' => true])]);
    }

    public function store(ExpenseCategoryRequest $request): RedirectResponse
    {
        ExpenseCategory::create($request->validated() + ['is_active' => true]);

        return redirect()->route('admin.expense-categories.index')->with('success', 'Kategori pengeluaran berhasil dibuat.');
    }

    public function edit(ExpenseCategory $expenseCategory): View
    {
        return view('admin.expense-categories.form', ['category' => $expenseCategory]);
    }

    public function update(ExpenseCategoryRequest $request, ExpenseCategory $expenseCategory): RedirectResponse
    {
        $expenseCategory->update($request->validated());

        return redirect()->route('admin.expense-categories.index')->with('success', 'Kategori pengeluaran diperbarui.');
    }

    public function destroy(ExpenseCategory $expenseCategory): RedirectResponse
    {
        $expenseCategory->update(['is_active' => false]);

        return redirect()->route('admin.expense-categories.index')->with('success', 'Kategori dinonaktifkan. Catatan pengeluaran lama tetap terhubung.');
    }
}
