<?php

namespace App\Models;

use App\Services\FinanceSummary;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['category_id', 'month', 'limit_amount'])]
class Budget extends Model
{
    protected function casts(): array
    {
        return ['category_id' => 'integer', 'limit_amount' => 'integer'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopeWithSpent(Builder $query, string $month): Builder
    {
        [$sql, $bindings] = FinanceSummary::spentSelect($month);

        return $query->select('budgets.*')->selectRaw($sql, $bindings)->withCasts(['spent' => 'integer']);
    }

    // PRD FR-5.3: batas, terpakai, sisa, dan rasio (status aman/hampir habis/terlampaui ditentukan frontend).
    public function toApi(): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'category' => $this->category?->name,
            'month' => $this->month,
            'limit_amount' => $this->limit_amount,
            'spent' => $this->spent,
            'remaining' => $this->limit_amount - $this->spent,
            'ratio' => round($this->spent / $this->limit_amount, 4),
        ];
    }
}
