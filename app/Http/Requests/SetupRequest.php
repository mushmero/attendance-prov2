<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Services\SetupService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SetupRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->user()?->hasRole('Superadmin') !== true) {
            return false;
        }

        if (app(SetupService::class)->isCompleted()) {
            abort(404);
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        $updates = [];

        foreach (['branch_code', 'department_tag', 'unit_tag', 'level_tag', 'shift_code'] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $updates[$field] = strtoupper(trim($this->input($field)));
            }
        }

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'company_name' => ['nullable', 'string', 'max:150'],
            'branch_code' => ['required', 'string', 'max:50', Rule::unique('branches', 'code')],
            'branch_name' => ['required', 'string', 'max:100'],
            'branch_timezone' => ['required', 'string', 'max:64', 'timezone:all'],
            'branch_address' => ['nullable', 'string', 'max:255'],
            'department_name' => ['required', 'string', 'max:100'],
            'department_tag' => ['required', 'string', 'max:50'],
            'unit_name' => ['required', 'string', 'max:100'],
            'unit_tag' => ['required', 'string', 'max:50'],
            'level_name' => ['required', 'string', 'max:100'],
            'level_tag' => ['required', 'string', 'max:50'],
            'shift_code' => ['required', 'string', 'max:50', Rule::unique('shifts', 'code')],
            'shift_name' => ['required', 'string', 'max:100'],
            'start_time' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'end_time' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'grace_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'break_minutes' => ['required', 'integer', 'min:0', 'max:720'],
            'overtime_threshold_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'work_days' => ['required', 'array', 'min:1'],
            'work_days.*' => ['integer', 'between:1,7', 'distinct'],
            'annual_leave_days' => ['nullable', 'numeric', 'min:0', 'max:366'],
            'medical_leave_days' => ['nullable', 'numeric', 'min:0', 'max:366'],
            'clock_in_time_limit' => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
        ];
    }
}
