<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['from_wallet_id', 'to_wallet_id', 'amount', 'transfer_date', 'note'])]
class Transfer extends Model
{
    protected function casts(): array
    {
        return ['from_wallet_id' => 'integer', 'to_wallet_id' => 'integer', 'amount' => 'integer', 'transfer_date' => 'date:Y-m-d'];
    }

    public function fromWallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'from_wallet_id');
    }

    public function toWallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'to_wallet_id');
    }

    public function toApi(): array
    {
        return [
            'id' => $this->id,
            'from_wallet_id' => $this->from_wallet_id,
            'to_wallet_id' => $this->to_wallet_id,
            'from' => $this->fromWallet?->name,
            'to' => $this->toWallet?->name,
            'amount' => $this->amount,
            'transfer_date' => $this->transfer_date->toDateString(),
            'note' => $this->note,
        ];
    }
}
