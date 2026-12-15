<?php

namespace App\Http\Requests;

use App\Services\Semester;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanTarifRequest extends FormRequest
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
        return [
            'tahun_ajaran' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', Rule::in([Semester::GANJIL, Semester::GENAP])],
            'nominal_semester' => ['required', 'integer', 'min:0', 'max:999999999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tahun_ajaran.regex' => 'Format tahun ajaran harus YYYY/YYYY, misalnya 2026/2027.',
            'nominal_semester.integer' => 'Nominal semester harus berupa angka tanpa titik atau koma.',
        ];
    }
}
