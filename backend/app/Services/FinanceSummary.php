<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

// Satu sumber angka untuk budget, dashboard, dan laporan (PRD FR-5, FR-7, FR-8).
// Transaksi bertanggal setelah hari ini belum dihitung (PRD OQ-10).
class FinanceSummary
{
    public function __construct(private User $user) {}

    // Rentang tanggal bulan "YYYY-MM", dipotong di hari ini; bulan yang belum tiba menghasilkan null.
    public static function range(string $month): ?array
    {
        $start = CarbonImmutable::createFromFormat('!Y-m', $month);
        $end = $start->endOfMonth()->min(CarbonImmutable::today());

        return $end->lt($start) ? null : [$start->toDateString(), $end->toDateString()];
    }

    public function totals(string $month): array
    {
        $row = $this->transactionsIn($month)
            ?->selectRaw("COALESCE(SUM(CASE WHEN type = 'pemasukan' THEN amount ELSE 0 END), 0) AS income")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'pengeluaran' THEN amount ELSE 0 END), 0) AS expense")
            ->first();
        $income = (int) ($row->income ?? 0);
        $expense = (int) ($row->expense ?? 0);

        return ['income' => $income, 'expense' => $expense, 'net' => $income - $expense];
    }

    public function expenseByCategory(string $month): array
    {
        $query = $this->transactionsIn($month);
        if (! $query) {
            return [];
        }

        return $query->join('categories', 'categories.id', '=', 'transactions.category_id')
            ->where('transactions.type', 'pengeluaran')
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('amount')
            ->orderBy('categories.name')
            ->get(['categories.name AS category', DB::raw('SUM(transactions.amount) AS amount')])
            ->map(fn ($r) => ['category' => $r->category, 'amount' => (int) $r->amount])
            ->all();
    }

    // Enam bulan yang berakhir di $month, dari yang paling lama.
    // shortcut: satu query per bulan (6 query kecil) agar SQL sama di MySQL dan SQLite; gabungkan jika laporan terasa lambat.
    public function trend(string $month): array
    {
        $end = CarbonImmutable::createFromFormat('!Y-m', $month);

        return collect(range(5, 0))
            ->map(fn (int $back) => $end->subMonthsNoOverflow($back)->format('Y-m'))
            ->map(fn (string $m) => ['month' => $m] + $this->totals($m))
            ->all();
    }

    // Kolom "spent" budget: total pengeluaran kategorinya pada bulan itu. Mengembalikan [sql, bindings].
    public static function spentSelect(string $month): array
    {
        $range = self::range($month);
        if (! $range) {
            return ['0 AS spent', []];
        }

        return ["(SELECT COALESCE(SUM(t.amount), 0) FROM transactions t WHERE t.category_id = budgets.category_id AND t.user_id = budgets.user_id AND t.type = 'pengeluaran' AND t.transaction_date BETWEEN ? AND ?) AS spent", $range];
    }

    private function transactionsIn(string $month): ?Builder
    {
        $range = self::range($month);

        return $range ? DB::table('transactions')->where('transactions.user_id', $this->user->id)->whereBetween('transactions.transaction_date', $range) : null;
    }
}
