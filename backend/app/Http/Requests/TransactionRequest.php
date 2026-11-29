<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

// PRD FR-4.1–4.2. Dipakai juga oleh jadwal berulang (dengan tanggal mulai, bukan tanggal transaksi).
class TransactionRequest extends FormRequest
{
    protected string $dateField = 'transaction_date';

    public function rules(): array
    {
        $uid = $this->user()->id;

        return [
            'type' => ['required', Rule::in(['pemasukan', 'pengeluaran'])],
            'amount' => ['required', 'integer', 'min:1', 'max:9999999999999'],
            $this->dateField => ['required', 'date_format:Y-m-d'],
            // Hanya dompet dan kategori milik sendiri yang dianggap ada.
            'wallet_id' => ['required', 'integer', Rule::exists('wallets', 'id')->where('user_id', $uid)],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('user_id', $uid)],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->hasAny(['type', 'category_id'])) {
                return;
            }
            $categoryType = DB::table('categories')->where('id', $this->input('category_id'))->value('type');
            if ($categoryType !== $this->input('type')) {
                $validator->errors()->add('category_id', 'Kategori tidak sesuai dengan tipe transaksi.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'type.required' => 'Pilih tipe transaksi.',
            'type.in' => 'Pilih tipe transaksi.',
            'amount.required' => 'Nominal wajib diisi.',
            'amount.integer' => 'Nominal harus bilangan bulat lebih dari 0.',
            'amount.min' => 'Nominal harus bilangan bulat lebih dari 0.',
            'amount.max' => 'Nominal terlalu besar.',
            "{$this->dateField}.required" => 'Tanggal wajib diisi.',
            "{$this->dateField}.date_format" => 'Format tanggal tidak valid.',
            'wallet_id.required' => 'Pilih dompet.',
            'wallet_id.integer' => 'Pilih dompet.',
            'wallet_id.exists' => 'Pilih dompet.',
            'category_id.required' => 'Pilih kategori.',
            'category_id.integer' => 'Pilih kategori.',
            'category_id.exists' => 'Pilih kategori.',
            'note.max' => 'Catatan maksimal 255 karakter.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['note' => trim((string) $this->input('note')) ?: null]);
    }
}
