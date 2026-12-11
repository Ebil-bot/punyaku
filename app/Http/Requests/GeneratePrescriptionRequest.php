<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GeneratePrescriptionRequest extends FormRequest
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
            'berat_badan_kg' => ['nullable', 'numeric', 'min:1', 'max:300'],
            'tinggi_badan_cm' => ['nullable', 'numeric', 'min:30', 'max:250'],
            'faktor_aktivitas' => ['nullable', 'numeric', 'min:1.0', 'max:2.5'],
            'faktor_stres' => ['nullable', 'numeric', 'min:0.8', 'max:2.5'],
            'alergen' => ['nullable', 'array'],
            'alergen.*' => ['string', 'max:50'],
        ];
    }
}
