<?php

namespace App\Http\Requests;

use App\Enums\MetodePembayaran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CatatPembayaranRequest extends FormRequest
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
            'tagihan_ids' => ['required', 'array', 'min:1'],
            'tagihan_ids.*' => ['required', 'integer', 'distinct', 'exists:tagihans,id'],
            'tanggal_pembayaran' => ['required', 'date', 'before_or_equal:today'],
            'metode' => ['required', Rule::enum(MetodePembayaran::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tagihan_ids.required' => 'Pilih minimal satu tagihan yang dibayar.',
            'tagihan_ids.*.distinct' => 'Tagihan yang dipilih tidak boleh ganda.',
            'tanggal_pembayaran.before_or_equal' => 'Tanggal pembayaran tidak boleh melebihi hari ini.',
        ];
    }
}
