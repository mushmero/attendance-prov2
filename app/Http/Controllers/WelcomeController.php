<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ClockAttendanceRequest;
use App\Services\AttendanceClockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class WelcomeController extends Controller
{
    public function __construct(
        private readonly AttendanceClockService $clockService,
    ) {}

    public function index(): View
    {
        return view('modules.attendances.create');
    }

    public function store(ClockAttendanceRequest $request): RedirectResponse
    {
        $peopleNo = (string) $request->validated('people_no');
        $clockIn = $request->validated('clock_in');
        $clockOut = $request->validated('clock_out');
        $clockMethod = (string) ($request->validated('clock_method') ?? 'kiosk');
        $deviceId = $request->validated('device_id');

        if ($clockIn === 'in') {
            $result = $this->clockService->clockIn($peopleNo, $clockMethod, $deviceId);
        } elseif ($clockOut === 'out') {
            $result = $this->clockService->clockOut($peopleNo);
        } else {
            $result = ['status' => 'error', 'message' => 'Error! Please contact administrator'];
        }

        match ($result['status']) {
            'success' => flash($result['message'])->success(),
            'warning' => flash($result['message'])->warning(),
            default => flash($result['message'])->error(),
        };

        return back();
    }
}
