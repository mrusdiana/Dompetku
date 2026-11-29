<?php

namespace App\Http\Controllers;

use App\Services\FinanceSummary;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// PRD FR-8: laporan bulanan, pengeluaran per kategori, dan tren 6 bulan. Transfer tidak dihitung.
class ReportController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $month = $request->validate(['month' => ['required', 'date_format:Y-m']], ['month.*' => 'Pilih bulan.'])['month'];
        $summary = new FinanceSummary($request->user());

        return response()->json([
            'month' => $month,
            ...$summary->totals($month),
            'by_category' => $summary->expenseByCategory($month),
            'trend' => $summary->trend($month),
        ]);
    }
}
