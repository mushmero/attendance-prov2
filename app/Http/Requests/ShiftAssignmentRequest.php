<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Departments;
use App\Models\People;
use App\Models\Units;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ShiftAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $type = $this->input('assignable_type');
        $map = [
            'people' => People::class,
            'department' => Departments::class,
            'departments' => Departments::class,
            'unit' => Units::class,
            'units' => Units::class,
        ];

        if (is_string($type) && isset($map[strtolower($type)])) {
            $this->merge([
                'assignable_type' => $map[strtolower($type)],
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'shift_id' => [
                'required',
                'integer',
                Rule::exists('shifts', 'id')->where('user_id', auth()->id()),
            ],
            'assignable_type' => [
                'required',
                'string',
                Rule::in([People::class, Departments::class, Units::class]),
            ],
            'assignable_id' => ['required', 'integer', 'min:1'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var class-string<People|Departments|Units> $type */
            $type = $this->input('assignable_type');
            $id = (int) $this->input('assignable_id');

            $exists = $type::query()
                ->where('id', $id)
                ->where('user_id', auth()->id())
                ->exists();

            if (! $exists) {
                $validator->errors()->add('assignable_id', 'The selected target record does not exist.');
            }
        });
    }
}
