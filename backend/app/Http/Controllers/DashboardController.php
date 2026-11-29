<?php

namespace App\Http\Controllers;

use App\Services\FinanceSummary;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// PRD FR-7: ringkasan bulan berjalan.
class DashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $month = now()->format('Y-m');
        $wallets = $user->wallets()->withBalance()->orderBy('name')->get();
        $recent = $user->transactions()->with(['wallet:id,name', 'category:id,name'])
            ->where('transaction_date', '<=', now()->toDateString())
            ->orderByDesc('transaction_date')->orderByDesc('id')->limit(5)->get();

        return response()->json([
            'month' => $month,
            'total_balance' => (int) $wallets->sum('balance'),
            ...(new FinanceSummary($user))->totals($month),
            'wallets' => $wallets,
            'budgets' => BudgetController::forMonth($user, $month),
            'recent' => $recent->map->toApi()->values(),
        ]);
    }
}
