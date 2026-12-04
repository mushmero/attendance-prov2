<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\PeopleCredential;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PeopleCredentialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('credential_uid') && is_string($this->input('credential_uid'))) {
            $this->merge([
                'credential_uid' => trim($this->input('credential_uid')),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'people_id' => [
                'required',
                'integer',
                Rule::exists('module_people', 'id')->where('user_id', auth()->id()),
            ],
            'credential_type' => ['required', 'string', Rule::in(PeopleCredential::TYPES)],
            'credential_uid' => [
                'required',
                'string',
                'max:191',
                Rule::unique('people_credentials', 'credential_uid')->where(
                    fn ($query) => $query->where('credential_type', (string) $this->input('credential_type'))
                ),
            ],
            'label' => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
