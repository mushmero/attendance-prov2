<?php

declare(strict_types=1);

namespace App\Http\Controllers\Module;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\View\View;

class AttendancesController extends Controller
{
    protected string $title = 'Attendance';

    public function __construct()
    {
        $this->middleware('autologout');
    }

    public function index(): View
    {
        $data = [];
        $today = Carbon::today();
        $array = Attendance::query()
            ->with('shift')
            ->whereBetween('created_at', [
                $today->copy()->startOfDay()->toDateTimeString(),
                $today->copy()->endOfDay()->toDateTimeString(),
            ])
            ->get();

        $heads = [
            'Staff No',
            'Shift',
            'Clock In',
            'Clock Out',
            'Late Mins',
            'Worked Mins',
            'OT Mins',
            'Status',
        ];

        foreach ($array as $arr) {
            $lateMinutes = (int) ($arr->late_minutes ?? 0);
            $workedMinutes = (int) ($arr->worked_minutes ?? 0);
            $overtimeMinutes = (int) ($arr->overtime_minutes ?? 0);

            $lateBadge = $lateMinutes > 0
                ? '<span class="badge badge-warning tabular-nums">'.e($lateMinutes.'m').'</span>'
                : '<span class="text-muted tabular-nums">0m</span>';

            $workedLabel = '<span class="tabular-nums">'.e($workedMinutes.'m').'</span>';

            $otBadge = $overtimeMinutes > 0
                ? '<span class="badge badge-info tabular-nums">'.e($overtimeMinutes.'m').'</span>'
                : '<span class="text-muted tabular-nums">0m</span>';

            $statusClass = match ($arr->status) {
                'Normal' => 'badge-success',
                'Late' => 'badge-warning',
                'Holiday' => 'badge-primary',
                default => 'badge-secondary',
            };

            $data[] = [
                e($arr->people_no),
                e($arr->shift?->name ?? 'Default'),
                $arr->clock_in ? e(Carbon::parse($arr->clock_in)->format('d/m/Y h:i:s A')) : '',
                $arr->clock_out ? e(Carbon::parse($arr->clock_out)->format('d/m/Y h:i:s A')) : '',
                $lateBadge,
                $workedLabel,
                $otBadge,
                '<span class="badge '.$statusClass.'">'.e($arr->status).'</span>',
            ];
        }

        $config = [
            'data' => $data,
            'order' => [[0, 'asc']],
            'columns' => [null, null, null, null, null, null, null, null],
        ];

        return view('modules.attendances.list', [
            'heads' => $heads,
            'config' => $config,
            'title' => $this->title,
            'table_title' => $this->title.' List for '.$today->format('d/m/Y'),
        ]);
    }
}
