<?php

namespace App\Http\Requests;

// PRD FR-6.1: field sama dengan transaksi, tetapi memakai tanggal mulai dan tanggal akhir opsional.
class RecurringRuleRequest extends TransactionRequest
{
    protected string $dateField = 'start_date';

    public function rules(): array
    {
        return parent::rules() + ['end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date']];
    }

    public function messages(): array
    {
        return parent::messages() + [
            'end_date.date_format' => 'Format tanggal tidak valid.',
            'end_date.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal mulai.',
        ];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge(['end_date' => $this->input('end_date') ?: null]);
    }
}
