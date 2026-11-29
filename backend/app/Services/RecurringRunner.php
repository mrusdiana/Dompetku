<?php

namespace App\Services;

use App\Models\RecurringRule;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

// PRD FR-6.4–6.6: buat transaksi untuk setiap jatuh tempo yang sudah lewat, termasuk yang terlewat.
class RecurringRunner
{
    // Mengembalikan jumlah transaksi baru. $userId membatasi ke satu pengguna (dipakai middleware).
    public function run(?int $userId = null): int
    {
        $today = CarbonImmutable::today();
        $ids = RecurringRule::query()
            ->where('is_active', true)
            ->whereDate('next_due_date', '<=', $today)
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->pluck('id');

        return $ids->sum(fn (int $id) => $this->runRule($id, $today));
    }

    private function runRule(int $id, CarbonImmutable $today): int
    {
        // Satu jadwal diproses dalam satu database transaction: transaksi dan jatuh tempo berikutnya
        // tersimpan bersama atau tidak sama sekali. lockForUpdate mencegah dua proses mengerjakan jadwal yang sama.
        return DB::transaction(function () use ($id, $today) {
            $rule = RecurringRule::lockForUpdate()->find($id);
            $created = 0;

            while ($rule && $rule->is_active && $rule->next_due_date->lte($today) && ! $rule->isFinished()) {
                $due = $rule->next_due_date->toDateString();
                // insertOrIgnore + unique (recurring_rule_id, due_date): proses yang berjalan dua kali tidak membuat duplikat.
                $created += DB::table('transactions')->insertOrIgnore([
                    'user_id' => $rule->user_id,
                    'wallet_id' => $rule->wallet_id,
                    'category_id' => $rule->category_id,
                    'type' => $rule->type,
                    'amount' => $rule->amount,
                    'note' => $rule->note,
                    'transaction_date' => $due,
                    'recurring_rule_id' => $rule->id,
                    'due_date' => $due,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $rule->occurrence++;
                $rule->next_due_date = $rule->dueDate($rule->occurrence);
            }
            $rule?->save();

            return $created;
        });
    }
}
