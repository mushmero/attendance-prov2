<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\LeaveType;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class LeaveRequestFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('half_day') || $this->input('half_day') === null || $this->input('half_day') === '') {
            $this->merge(['half_day' => 'none']);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'people_id' => ['required', 'integer', 'exists:module_people,id'],
            'leave_type_id' => ['required', 'integer', 'exists:leave_types,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'half_day' => ['required', Rule::in(['none', 'am', 'pm'])],
            'reason' => ['required', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $halfDay = (string) $this->input('half_day', 'none');
            $startDate = $this->input('start_date');
            $endDate = $this->input('end_date');

            if ($halfDay !== 'none' && is_string($startDate) && is_string($endDate) && $startDate !== '' && $endDate !== '') {
                if (! Carbon::parse($startDate)->isSameDay(Carbon::parse($endDate))) {
                    $validator->errors()->add('half_day', 'Half-day leave is only allowed for single-day requests.');
                }
            }

            $leaveTypeId = $this->input('leave_type_id');
            if ($leaveTypeId !== null) {
                $leaveType = LeaveType::query()
                    ->where('user_id', auth()->id())
                    ->find($leaveTypeId);
                if ($leaveType?->requires_attachment && ! $this->hasFile('attachment')) {
                    $validator->errors()->add('attachment', 'An attachment is required for this leave type.');
                }
            }
        });
    }
}
