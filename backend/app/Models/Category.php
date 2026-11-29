<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

#[Fillable(['name', 'type'])]
#[Hidden(['user_id', 'created_at', 'updated_at'])]
class Category extends Model
{
    public function isInUse(): bool
    {
        return DB::table('transactions')->where('category_id', $this->id)->exists()
            || DB::table('budgets')->where('category_id', $this->id)->exists()
            || DB::table('recurring_rules')->where('category_id', $this->id)->exists();
    }
}
