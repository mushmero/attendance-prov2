<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Branch;
use App\Models\People;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePeopleRequest extends FormRequest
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
        $personId = $this->route('id');

        return [
            'fullname' => ['required', 'string', 'max:255'],
            'gender' => ['nullable', 'string', 'in:Male,Female,Prefer Not To Say'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'integer', 'min:0', 'max:999999999'],
            'state' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:10'],
            'level' => ['required', 'integer', 'exists:module_levels,id'],
            'department' => ['nullable', 'integer', 'exists:module_departments,id'],
            'unit' => ['nullable', 'integer', 'exists:module_units,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'supervisor_id' => ['nullable', 'integer', 'exists:module_people,id'],
            'account_user_id' => [
                'nullable',
                'integer',
                'exists:users,id',
                Rule::unique('module_people', 'account_user_id')->ignore($personId),
            ],
            'employment_status' => ['nullable', 'string', Rule::in(People::EMPLOYMENT_STATUSES)],
            'joined_at' => ['nullable', 'date'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $user = $this->user();
            if ($user === null) {
                return;
            }

            $isSuperadmin = $user->hasRole('Superadmin');
            $currentPersonId = $this->route('id');
            $currentPerson = $currentPersonId !== null ? People::find((int) $currentPersonId) : null;
            $ownerId = $currentPerson?->user_id ?? $user->id;

            $branchId = $this->input('branch_id');
            if ($branchId !== null && $branchId !== '' && ! $isSuperadmin) {
                $ownsBranch = Branch::query()
                    ->where('id', (int) $branchId)
                    ->where('user_id', $ownerId)
                    ->exists();

                if (! $ownsBranch) {
                    $validator->errors()->add('branch_id', 'Selected branch is invalid.');
                }
            }

            $supervisorId = $this->input('supervisor_id');
            if ($supervisorId !== null && $supervisorId !== '') {
                if ($currentPersonId !== null && (int) $supervisorId === (int) $currentPersonId) {
                    $validator->errors()->add('supervisor_id', 'A staff member cannot supervise themselves.');

                    return;
                }

                if (! $isSuperadmin) {
                    $ownsSupervisor = People::query()
                        ->where('id', (int) $supervisorId)
                        ->where('user_id', $ownerId)
                        ->exists();

                    if (! $ownsSupervisor) {
                        $validator->errors()->add('supervisor_id', 'Selected supervisor is invalid.');
                    }
                }
            }

            $accountUserId = $this->input('account_user_id');
            if ($accountUserId !== null && $accountUserId !== '' && ! $isSuperadmin) {
                $targetUser = User::find((int) $accountUserId);
                if ($targetUser !== null && $targetUser->hasRole('Superadmin')) {
                    $validator->errors()->add('account_user_id', 'Selected user account cannot be linked.');
                }
            }
        });
    }
}
