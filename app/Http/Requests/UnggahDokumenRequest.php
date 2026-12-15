<?php

namespace App\Http\Requests;

use App\Enums\JenisDokumen;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UnggahDokumenRequest extends FormRequest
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
        $ekstensi = implode(',', config('spp.ekstensi_dokumen'));

        return [
            'jenis' => ['required', Rule::enum(JenisDokumen::class)],
            'berkas' => [
                'required',
                'file',
                'mimes:'.$ekstensi,
                'extensions:'.$ekstensi,
                'max:'.config('spp.max_dokumen_kb'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'berkas.mimes' => 'Berkas harus berupa JPG, JPEG, PNG, atau PDF.',
            'berkas.extensions' => 'Ekstensi berkas harus JPG, JPEG, PNG, atau PDF.',
            'berkas.max' => 'Ukuran berkas maksimal '.number_format(config('spp.max_dokumen_kb') / 1024, 0, ',', '.').' MB.',
        ];
    }
}
