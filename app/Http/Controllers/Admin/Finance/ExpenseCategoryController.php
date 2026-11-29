<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Enums\ExpenseType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExpenseCategoryRequest;
use App\Models\ExpenseCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** PRD-05 FIN - Kategori pengeluaran (FIN-FR-012). Tidak ada hapus; kategori dinonaktifkan. */
class ExpenseCategoryController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', ExpenseCategory::class);

        return view('admin.expense-categories.index', [
            'categories' => ExpenseCategory::query()->withCount('expenses')->orderBy('type')->orderBy('name')->get(),
            'types' => ExpenseType::cases(),
        ]);
    }

    public function store(ExpenseCategoryRequest $request): RedirectResponse
    {
        Gate::authorize('create', ExpenseCategory::class);

        ExpenseCategory::create($request->validated());

        return redirect()->route('admin.expense-categories.index')->with('success', 'Kategori ditambahkan.');
    }

    public function update(ExpenseCategoryRequest $request, ExpenseCategory $expenseCategory): RedirectResponse
    {
        Gate::authorize('update', $expenseCategory);

        $data = $request->validated();

        // Jenis kategori tidak boleh berubah jika sudah dipakai (termasuk yang sudah dihapus), agar laporan tetap konsisten.
        if ($data['type'] !== $expenseCategory->type->value && $expenseCategory->expenses()->withTrashed()->exists()) {
            return back()->with('error', 'Jenis kategori tidak dapat diubah karena sudah dipakai pengeluaran.');
        }

        $expenseCategory->update($data);

        return redirect()->route('admin.expense-categories.index')->with('success', 'Kategori diperbarui.');
    }
}
