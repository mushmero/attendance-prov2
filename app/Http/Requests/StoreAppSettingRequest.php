<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAppSettingRequest extends FormRequest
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
            'parameter' => ['required', 'string', 'max:255', Rule::unique('module_appsetting', 'parameter')],
            'value' => ['nullable', 'string', 'max:255'],
        ];
    }
}
