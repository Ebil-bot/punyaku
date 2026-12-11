<?php

namespace App\Http\Requests;

use App\Enums\KelasDiet;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ValidatePrescriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'diet_final' => ['required', Rule::enum(KelasDiet::class)],
            'alasan_perubahan' => ['nullable', 'string', 'max:500'],
            'menu_id' => ['required', 'integer', 'min:0'],
            'nama_menu' => ['nullable', 'string', 'max:150'],
            'daftar_menu' => ['nullable', 'array'],
            'daftar_menu.*' => ['string', 'max:150'],
        ];
    }
}
