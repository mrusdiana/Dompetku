<?php

namespace App\Http\Controllers;

use App\Models\User;

abstract class Controller
{
    // Peringatan saldo negatif setelah simpan (PRD FR-2.6, FR-4A.5); transaksi tetap tersimpan.
    protected function negativeWarning(User $user, int $walletId): ?string
    {
        $wallet = $user->wallets()->withBalance()->find($walletId);

        return $wallet && $wallet->balance < 0 ? "Saldo {$wallet->name} sekarang negatif." : null;
    }
}
