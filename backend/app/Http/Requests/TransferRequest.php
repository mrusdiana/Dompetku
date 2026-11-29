<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// PRD FR-4A.1–4A.2.
class TransferRequest extends FormRequest
{
    public function rules(): array
    {
        $ownWallet = Rule::exists('wallets', 'id')->where('user_id', $this->user()->id);

        return [
            'from_wallet_id' => ['required', 'integer', $ownWallet],
            'to_wallet_id' => ['required', 'integer', $ownWallet, 'different:from_wallet_id'],
            'amount' => ['required', 'integer', 'min:1', 'max:9999999999999'],
            'transfer_date' => ['required', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'from_wallet_id.*' => 'Pilih dompet asal.',
            'to_wallet_id.different' => 'Dompet tujuan harus berbeda dari dompet asal.',
            'to_wallet_id.*' => 'Pilih dompet tujuan.',
            'amount.required' => 'Nominal wajib diisi.',
            'amount.integer' => 'Nominal harus bilangan bulat lebih dari 0.',
            'amount.min' => 'Nominal harus bilangan bulat lebih dari 0.',
            'amount.max' => 'Nominal terlalu besar.',
            'transfer_date.required' => 'Tanggal wajib diisi.',
            'transfer_date.date_format' => 'Format tanggal tidak valid.',
            'note.max' => 'Catatan maksimal 255 karakter.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['note' => trim((string) $this->input('note')) ?: null]);
    }
}
