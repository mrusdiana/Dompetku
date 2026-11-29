<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['wallet_id', 'category_id', 'type', 'amount', 'transaction_date', 'note'])]
class Transaction extends Model
{
    protected function casts(): array
    {
        return ['wallet_id' => 'integer', 'category_id' => 'integer', 'recurring_rule_id' => 'integer', 'amount' => 'integer', 'transaction_date' => 'date:Y-m-d', 'due_date' => 'date:Y-m-d'];
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    // Bentuk respons sesuai kontrak DESIGN.md §8; nama dompet dan kategori ikut agar daftar tidak perlu request tambahan.
    public function toApi(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'amount' => $this->amount,
            'transaction_date' => $this->transaction_date->toDateString(),
            'note' => $this->note,
            'wallet_id' => $this->wallet_id,
            'category_id' => $this->category_id,
            'wallet' => $this->wallet?->name,
            'category' => $this->category?->name,
            'recurring_rule_id' => $this->recurring_rule_id,
        ];
    }
}
