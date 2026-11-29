<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['pemasukan', 'pengeluaran'])],
            // Nama unik per pengguna per tipe; saat ubah, kategori itu sendiri dikecualikan.
            'name' => ['required', 'string', 'max:60', Rule::unique('categories')->where('user_id', $this->user()->id)->where('type', $this->input('type'))->ignore($this->route('category'))],
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => 'Pilih tipe kategori.',
            'type.in' => 'Pilih tipe kategori.',
            'name.required' => 'Nama wajib diisi.',
            'name.max' => 'Nama maksimal 60 karakter.',
            'name.unique' => 'Nama kategori sudah dipakai.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['name' => trim((string) $this->input('name'))]);
    }
}
