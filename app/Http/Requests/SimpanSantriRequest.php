<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanSantriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isBendahara() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $santri = $this->route('santri');

        return [
            'nama' => ['required', 'string', 'max:100'],
            'nis' => [
                'required',
                'string',
                'max:30',
                'regex:/^[0-9A-Za-z.\-]+$/',
                Rule::unique('santris', 'nis')->ignore($santri?->id),
            ],
            'kelas' => ['required', 'string', 'max:50'],
            'tanggal_masuk' => ['required', 'date', 'before_or_equal:today'],
            'aktif' => ['required', 'boolean'],
            'password_portal' => ['nullable', 'string', 'min:6', 'max:100'],
            'nik_wali' => ['nullable', 'digits:16'],
            'nama_wali' => ['nullable', 'string', 'max:100'],
            'password_wali' => ['nullable', 'string', 'min:6', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nis.regex' => 'NIS hanya boleh berisi huruf, angka, titik, dan tanda hubung.',
            'nik_wali.digits' => 'NIK wali harus terdiri dari 16 angka.',
            'tanggal_masuk.before_or_equal' => 'Tanggal masuk tidak boleh melebihi hari ini.',
        ];
    }
}
