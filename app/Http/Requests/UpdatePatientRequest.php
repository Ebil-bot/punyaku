<?php

namespace App\Http\Requests;

use App\Enums\JenisKelamin;
use App\Models\Pasien;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePatientRequest extends FormRequest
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
        /** @var Pasien|null $patient */
        $patient = $this->route('patient');

        return [
            'no_rm' => ['sometimes', 'string', 'max:30', Rule::unique('pasien', 'no_rm')->ignore($patient?->id)],
            'nama' => ['sometimes', 'string', 'max:100'],
            'usia' => ['sometimes', 'integer', 'min:0', 'max:130'],
            'jenis_kelamin' => ['sometimes', Rule::enum(JenisKelamin::class)],
            'kamar' => ['sometimes', 'string', 'max:50'],
        ];
    }
}
