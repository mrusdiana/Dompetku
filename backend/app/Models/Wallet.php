<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

#[Fillable(['name', 'type', 'initial_balance'])]
#[Hidden(['user_id', 'created_at', 'updated_at'])]
class Wallet extends Model
{
    protected function casts(): array
    {
        return ['user_id' => 'integer', 'initial_balance' => 'integer'];
    }

    // Saldo = saldo awal + pemasukan − pengeluaran + transfer masuk − transfer keluar (PRD FR-2.3).
    // Transaksi/transfer bertanggal masa depan belum dihitung (PRD OQ-10). Dihitung, tidak disimpan, agar tidak pernah selisih.
    public function scopeWithBalance(Builder $query): Builder
    {
        $today = now()->toDateString();
        $transactions = DB::table('transactions')
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'pemasukan' THEN amount ELSE -amount END), 0)")
            ->whereColumn('wallet_id', 'wallets.id')
            ->where('transaction_date', '<=', $today);
        $transfersIn = DB::table('transfers')->selectRaw('COALESCE(SUM(amount), 0)')->whereColumn('to_wallet_id', 'wallets.id')->where('transfer_date', '<=', $today);
        $transfersOut = DB::table('transfers')->selectRaw('COALESCE(SUM(amount), 0)')->whereColumn('from_wallet_id', 'wallets.id')->where('transfer_date', '<=', $today);

        return $query->select('wallets.*')
            ->selectRaw(
                'wallets.initial_balance + ('.$transactions->toSql().') + ('.$transfersIn->toSql().') - ('.$transfersOut->toSql().') AS balance',
                [...$transactions->getBindings(), ...$transfersIn->getBindings(), ...$transfersOut->getBindings()],
            )
            ->withCasts(['balance' => 'integer']);
    }

    public function isInUse(): bool
    {
        return DB::table('transactions')->where('wallet_id', $this->id)->exists()
            || DB::table('transfers')->where('from_wallet_id', $this->id)->orWhere('to_wallet_id', $this->id)->exists()
            || DB::table('recurring_rules')->where('wallet_id', $this->id)->exists();
    }
}
