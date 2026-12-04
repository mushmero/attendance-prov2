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
            ->whereBetween('created_at', [
                $today->copy()->startOfDay()->toDateTimeString(),
                $today->copy()->endOfDay()->toDateTimeString(),
            ])
            ->get();

        $heads = [
            'Staff No',
            'Clock In',
            'Clock Out',
            'Status',
        ];

        foreach ($array as $arr) {
            $data[] = [
                e($arr->people_no),
                $arr->clock_in ? Carbon::parse($arr->clock_in)->format('d/m/Y h:i:s A') : '',
                $arr->clock_out ? Carbon::parse($arr->clock_out)->format('d/m/Y h:i:s A') : '',
                e($arr->status),
            ];
        }

        $config = [
            'data' => $data,
            'order' => [[0, 'asc']],
            'columns' => [null, null, null, null],
        ];

        return view('modules.attendances.list', [
            'heads' => $heads,
            'config' => $config,
            'title' => $this->title,
            'table_title' => $this->title.' List for '.$today->format('d/m/Y'),
        ]);
    }
}
