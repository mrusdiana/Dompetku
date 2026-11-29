<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['wallet_id', 'category_id', 'type', 'amount', 'note', 'start_date', 'end_date'])]
class RecurringRule extends Model
{
    protected function casts(): array
    {
        return [
            'wallet_id' => 'integer',
            'category_id' => 'integer',
            'amount' => 'integer',
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
            'next_due_date' => 'immutable_date',
            'is_active' => 'boolean',
        ];
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    // Jatuh tempo ke-n dihitung dari tanggal mulai, bukan dari jatuh tempo sebelumnya,
    // supaya jadwal tanggal 31 kembali ke 31 setelah melewati Februari (PRD FR-6.2).
    public function dueDate(int $occurrence): CarbonImmutable
    {
        return $this->start_date->addMonthsNoOverflow($occurrence);
    }

    public function isFinished(): bool
    {
        return $this->end_date !== null && $this->next_due_date->gt($this->end_date);
    }

    public function toApi(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'amount' => $this->amount,
            'wallet_id' => $this->wallet_id,
            'category_id' => $this->category_id,
            'wallet' => $this->wallet?->name,
            'category' => $this->category?->name,
            'note' => $this->note,
            'start_date' => $this->start_date->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'next_due_date' => $this->next_due_date->toDateString(),
            'is_active' => $this->is_active,
            'is_finished' => $this->isFinished(),
        ];
    }
}
