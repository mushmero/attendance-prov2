<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClockAttendanceRequest extends FormRequest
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
            'people_no' => ['required', 'string', 'max:64'],
            'clock_in' => ['nullable', 'string', 'in:in'],
            'clock_out' => ['nullable', 'string', 'in:out'],
            'clock_method' => ['nullable', 'string', Rule::in(config('attendance.clock_methods', ['kiosk']))],
            'device_id' => ['nullable', 'string', 'max:128'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'people_no.required' => 'The staff no is required',
        ];
    }
}
