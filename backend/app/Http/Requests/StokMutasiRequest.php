<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class StokMutasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'barang_id' => ['required', 'integer', 'exists:barang,id'],
            'tipe' => ['required', Rule::in(['masuk', 'keluar'])],
            'jumlah' => ['required', 'integer', 'min:1'],
            'keterangan' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'barang_id.required' => 'Barang wajib dipilih.',
            'barang_id.integer' => 'Barang harus berupa angka.',
            'barang_id.exists' => 'Barang yang dipilih tidak ditemukan.',
            'tipe.required' => 'Tipe mutasi wajib diisi.',
            'tipe.in' => 'Tipe mutasi harus "masuk" atau "keluar".',
            'jumlah.required' => 'Jumlah wajib diisi.',
            'jumlah.integer' => 'Jumlah harus berupa bilangan bulat.',
            'jumlah.min' => 'Jumlah minimal 1.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        Log::warning('Validasi input stok mutasi gagal', [
            'user_id' => auth()->id() ?? 'guest',
            'action' => $this->method() . ' ' . $this->path(),
            'alasan' => 'validasi_input_gagal',
            'field_error' => array_keys($validator->errors()->toArray()),
        ]);

        parent::failedValidation($validator);
    }
}