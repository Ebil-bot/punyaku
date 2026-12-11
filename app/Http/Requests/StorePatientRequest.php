<?php

namespace App\Http\Requests;

use App\Enums\JenisKelamin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePatientRequest extends FormRequest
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
            'no_rm' => ['required', 'string', 'max:30', 'unique:pasien,no_rm'],
            'nama' => ['required', 'string', 'max:100'],
            'usia' => ['required', 'integer', 'min:0', 'max:130'],
            'jenis_kelamin' => ['required', Rule::enum(JenisKelamin::class)],
            'kamar' => ['required', 'string', 'max:50'],
        ];
    }
}
