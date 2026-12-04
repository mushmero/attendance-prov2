<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Services\EnterpriseReportService;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class ReportFilterRequest extends FormRequest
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
            'report_type' => ['nullable', 'string', 'in:'.implode(',', EnterpriseReportService::REPORT_TYPES)],
            'filter' => ['nullable', 'string', 'in:All,Today,ThisMonth,Custom'],
            'fromDate' => ['nullable', 'required_if:filter,Custom', 'date'],
            'toDate' => ['nullable', 'required_if:filter,Custom', 'date', 'after_or_equal:fromDate'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'department_id' => ['nullable', 'integer', 'exists:module_departments,id'],
            'unit_id' => ['nullable', 'integer', 'exists:module_units,id'],
            'shift_id' => ['nullable', 'integer', 'exists:shifts,id'],
            'status' => ['nullable', 'string', 'max:30'],
            'clock_method' => ['nullable', 'string', 'max:30'],
            'format' => ['nullable', 'string', 'in:xlsx,csv'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->hasAny(['fromDate', 'toDate'])) {
                return;
            }

            $fromDate = $this->input('fromDate');
            $toDate = $this->input('toDate');
            $filter = $this->input('filter');

            if (empty($fromDate) || empty($toDate)) {
                return;
            }

            if ($filter !== null && $filter !== '' && $filter !== 'Custom') {
                return;
            }

            $days = Carbon::parse((string) $fromDate)->diffInDays(Carbon::parse((string) $toDate));
            if ($days > EnterpriseReportService::MAX_CUSTOM_RANGE_DAYS) {
                $validator->errors()->add(
                    'toDate',
                    'Custom date range cannot exceed '.EnterpriseReportService::MAX_CUSTOM_RANGE_DAYS.' days.'
                );
            }
        });
    }
}
