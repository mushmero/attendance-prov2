<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BranchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    protected function prepareForValidation(): void
    {
        $updates = [];

        if ($this->has('code') && is_string($this->input('code'))) {
            $updates['code'] = strtoupper(trim($this->input('code')));
        }

        if (! $this->filled('timezone')) {
            $updates['timezone'] = (string) config('app.timezone', 'UTC');
        }

        if (! $this->filled('geofence_radius_meters')) {
            $updates['geofence_radius_meters'] = 150;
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
        $branchId = $this->route('id');

        return [
            'name' => ['required', 'string', 'max:100'],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('branches', 'code')->ignore($branchId),
            ],
            'address' => ['nullable', 'string', 'max:255'],
            'timezone' => ['required', 'string', 'max:64', 'timezone:all'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'geofence_radius_meters' => ['nullable', 'integer', 'min:1', 'max:50000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
