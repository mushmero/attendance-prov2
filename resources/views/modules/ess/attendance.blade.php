@extends('lapdash::page')

@section(config('adminlte.title'), 'AdminLTE')

@section('content_header')
    <h1 class="m-0 text-dark">{{ $title }}</h1>
@stop

@section('content')
    <div class="row">
        <div class="col-12">
            @include('flash::message')

            @if ($person === null)
                <div class="alert alert-info mb-0">
                    <i class="fas fa-info-circle mr-2"></i>
                    No staff profile is linked to your login account yet. Please contact your HR administrator to link your account.
                </div>
            @else
                <div class="row">
                    <div class="col-12 col-md-6">
                        <x-adminlte-card title="My Profile Summary" theme="default" icon="fas fa-sm fa-user" collapsible>
                            <div class="d-flex justify-content-between py-1 border-bottom">
                                <span class="text-muted small">Staff No</span>
                                <span class="font-weight-bold tabular-nums">{{ $person->people_no }}</span>
                            </div>
                            <div class="d-flex justify-content-between py-1 border-bottom">
                                <span class="text-muted small">Full Name</span>
                                <span class="font-weight-bold">{{ $person->fullname }}</span>
                            </div>
                            <div class="d-flex justify-content-between py-1 border-bottom">
                                <span class="text-muted small">Branch</span>
                                <span>{{ $person->branch?->name ?? '-' }}</span>
                            </div>
                            <div class="d-flex justify-content-between py-1">
                                <span class="text-muted small">Department</span>
                                <span>{{ $person->department?->name ?? '-' }}</span>
                            </div>
                        </x-adminlte-card>
                    </div>

                    <div class="col-12 col-md-6">
                        <x-adminlte-card title="Current Shift" theme="default" icon="fas fa-sm fa-clock" collapsible>
                            @if ($currentShift === null)
                                <p class="text-muted small mb-0">No active shift is currently assigned to your profile.</p>
                            @else
                                <div class="d-flex justify-content-between align-items-center py-1 border-bottom">
                                    <span class="text-muted small">Shift</span>
                                    <span class="font-weight-bold">
                                        {{ $currentShift->name }}
                                        <span class="ap-pill ap-pill-neutral ml-1">{{ $currentShift->code }}</span>
                                    </span>
                                </div>
                                <div class="d-flex justify-content-between py-1 border-bottom">
                                    <span class="text-muted small">Schedule</span>
                                    <span class="tabular-nums font-weight-bold">
                                        {{ $currentShift->start_time }} – {{ $currentShift->end_time }}
                                        @if ($currentShift->is_overnight)
                                            <span class="ap-pill ap-pill-warning ml-1">Overnight</span>
                                        @endif
                                    </span>
                                </div>
                                <div class="d-flex justify-content-between py-1">
                                    <span class="text-muted small">Late Grace</span>
                                    <span class="tabular-nums">{{ (int) $currentShift->grace_minutes }} mins</span>
                                </div>
                            @endif
                        </x-adminlte-card>
                    </div>
                </div>

                <x-adminlte-card title="Recent Attendance History" theme="default" icon="fas fa-sm fa-calendar-check" collapsible>
                    <div class="table-responsive">
                        <table class="table table-hover table-sm mb-0">
                            <thead>
                                <tr>
                                    <th>Clock In</th>
                                    <th>Clock Out</th>
                                    <th>Shift</th>
                                    <th class="text-right">Late (m)</th>
                                    <th class="text-right">Worked (m)</th>
                                    <th class="text-right">OT (m)</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($attendances as $att)
                                    @php
                                        $attStatus = $att->status ?? 'Recorded';
                                        $pillClass = match ($attStatus) {
                                            'Normal', 'Present' => 'ap-pill-success',
                                            'Late' => 'ap-pill-warning',
                                            'Absent' => 'ap-pill-danger',
                                            default => 'ap-pill-neutral',
                                        };
                                    @endphp
                                    <tr>
                                        <td class="tabular-nums">{{ $att->clock_in ? \Carbon\Carbon::parse($att->clock_in)->format('Y-m-d H:i') : '-' }}</td>
                                        <td class="tabular-nums">{{ $att->clock_out ? \Carbon\Carbon::parse($att->clock_out)->format('Y-m-d H:i') : '-' }}</td>
                                        <td>{{ $att->shift?->name ?? '-' }}</td>
                                        <td class="text-right tabular-nums">{{ (int) ($att->late_minutes ?? 0) }}</td>
                                        <td class="text-right tabular-nums">{{ (int) ($att->worked_minutes ?? 0) }}</td>
                                        <td class="text-right tabular-nums">{{ (int) ($att->overtime_minutes ?? 0) }}</td>
                                        <td>
                                            <span class="ap-pill {{ $pillClass }}">{{ $attStatus }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">
                                            No attendance records found.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-adminlte-card>
            @endif
        </div>
    </div>
@stop
