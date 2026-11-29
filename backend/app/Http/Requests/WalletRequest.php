<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WalletRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            // Nama unik per pengguna; saat ubah, dompet itu sendiri dikecualikan.
            'name' => ['required', 'string', 'max:60', Rule::unique('wallets')->where('user_id', $this->user()->id)->ignore($this->route('wallet'))],
            'type' => ['required', Rule::in(['tunai', 'bank', 'e-wallet'])],
            'initial_balance' => ['required', 'integer', 'between:-9999999999999,9999999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama wajib diisi.',
            'name.max' => 'Nama maksimal 60 karakter.',
            'name.unique' => 'Nama dompet sudah dipakai.',
            'type.required' => 'Pilih jenis dompet.',
            'type.in' => 'Pilih jenis dompet.',
            'initial_balance.required' => 'Saldo awal wajib diisi.',
            'initial_balance.integer' => 'Saldo awal harus bilangan bulat.',
            'initial_balance.between' => 'Saldo awal terlalu besar.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['name' => trim((string) $this->input('name'))]);
    }
}
