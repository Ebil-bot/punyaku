<?php

namespace App\Http\Requests;

use App\Enums\JenisKelamin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRecordRequest extends FormRequest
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
            'tanggal' => ['required', 'date'],
            'diagnosa_medis' => ['required', 'string', 'max:150'],
            'kelompok_umur' => ['nullable', 'string', 'max:20'],
            'jenis_kelamin' => ['nullable', Rule::enum(JenisKelamin::class)],
        ];
    }
}
