<?php

namespace App\Http\Requests;

use App\Enums\KelasDiet;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBlindTestRequest extends FormRequest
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
            'sample_id' => ['required', 'string', 'max:50'],
            'system_diet' => ['required', Rule::enum(KelasDiet::class)],
            'expert_diet' => ['required', Rule::enum(KelasDiet::class)],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
