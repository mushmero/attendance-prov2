<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\SetupRequest;
use App\Services\SetupService;
use DateTimeZone;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SetupController extends Controller
{
    public function __construct(
        private readonly SetupService $setupService,
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()?->hasRole('Superadmin') === true, 403);
        abort_if($this->setupService->isCompleted(), 404);

        return view('setup.index', [
            'timezones' => DateTimeZone::listIdentifiers(),
            'defaults' => [
                'company_name' => (string) config('app.name', 'Attendance Pro'),
                'branch_code' => 'HQ',
                'branch_name' => 'Headquarters',
                'branch_timezone' => (string) config('app.timezone', 'UTC'),
                'branch_address' => '',
                'department_name' => 'General',
                'department_tag' => 'GEN',
                'unit_name' => 'Operations',
                'unit_tag' => 'OPS',
                'level_name' => 'Staff',
                'level_tag' => 'STF',
                'shift_code' => 'DAY',
                'shift_name' => 'Standard Day Shift',
                'start_time' => '09:00',
                'end_time' => '18:00',
                'grace_minutes' => 15,
                'break_minutes' => 60,
                'overtime_threshold_minutes' => 480,
                'work_days' => [1, 2, 3, 4, 5],
                'annual_leave_days' => 14,
                'medical_leave_days' => 14,
                'clock_in_time_limit' => '09:00:00',
            ],
        ]);
    }

    public function store(SetupRequest $request): RedirectResponse
    {
        abort_unless($request->user()?->hasRole('Superadmin') === true, 403);
        abort_if($this->setupService->isCompleted(), 404);

        $user = $request->user();
        abort_if($user === null, 403);

        try {
            $this->setupService->complete($request->validated(), $user);
        } catch (DomainException) {
            abort(404);
        }

        return redirect()
            ->route('home')
            ->with('success', 'Initial setup completed successfully.');
    }
}
