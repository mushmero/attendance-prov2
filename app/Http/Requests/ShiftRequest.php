<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShiftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge([
                'code' => strtoupper(trim((string) $this->input('code'))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:50', Rule::unique('shifts', 'code')->ignore($id)],
            'start_time' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'end_time' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'is_overnight' => ['sometimes', 'boolean'],
            'grace_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'early_leave_grace_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'break_minutes' => ['required', 'integer', 'min:0', 'max:720'],
            'overtime_threshold_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'work_days' => ['required', 'array', 'min:1'],
            'work_days.*' => ['integer', 'between:1,7'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
