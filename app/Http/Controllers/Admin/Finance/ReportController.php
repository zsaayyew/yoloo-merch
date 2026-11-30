<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Enums\OrderChannel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Finance\ReportFilterRequest;
use App\Models\ExpenseCategory;
use App\Services\Finance\ReportService;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(ReportFilterRequest $request, ReportService $reports): View
    {
        $filters = $request->validated();
        $from = $filters['from'] ?? now()->startOfMonth()->toDateString();
        $to = $filters['to'] ?? now()->toDateString();
        $filters['from'] = $from;
        $filters['to'] = $to;

        return view('admin.reports.index', [
            'filters' => $filters,
            'report' => $reports->build($from, $to, isset($filters['expense_category_id']) ? (int) $filters['expense_category_id'] : null, $filters['channel'] ?? null),
            'categories' => ExpenseCategory::where('is_active', true)->orderBy('name')->get(),
            'channels' => collect(OrderChannel::cases())->mapWithKeys(fn ($channel) => [$channel->value => $channel->label()]),
        ]);
    }
}
