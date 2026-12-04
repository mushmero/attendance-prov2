<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class RegularizationRequest extends FormRequest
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
            'people_id' => ['required', 'integer', 'exists:module_people,id'],
            'attendance_id' => ['nullable', 'integer', 'exists:module_attendances,id'],
            'target_date' => ['required', 'date'],
            'requested_clock_in' => ['nullable', 'date', 'required_without:requested_clock_out'],
            'requested_clock_out' => ['nullable', 'date', 'required_without:requested_clock_in'],
            'reason' => ['required', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $in = $this->input('requested_clock_in');
            $out = $this->input('requested_clock_out');

            if (is_string($in) && $in !== '' && is_string($out) && $out !== '') {
                if (Carbon::parse($out)->lte(Carbon::parse($in))) {
                    $validator->errors()->add('requested_clock_out', 'Requested clock-out must be after requested clock-in.');
                }
            }
        });
    }
}
