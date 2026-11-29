<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// PRD FR-5.1: satu budget per kategori pengeluaran per bulan.
class BudgetRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('user_id', $this->user()->id)->where('type', 'pengeluaran')],
            'month' => ['required', 'date_format:Y-m'],
            'limit_amount' => ['required', 'integer', 'min:1', 'max:9999999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.*' => 'Pilih kategori pengeluaran.',
            'month.*' => 'Pilih bulan.',
            'limit_amount.max' => 'Batas terlalu besar.',
            'limit_amount.*' => 'Batas harus bilangan bulat lebih dari 0.',
        ];
    }
}
