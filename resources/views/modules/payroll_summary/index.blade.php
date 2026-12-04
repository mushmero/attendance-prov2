@extends('lapdash::page')

@section(config('adminlte.title'), 'AdminLTE')

@section('content_header')
    <h1 class="m-0 text-dark">{{ $title }}</h1>
@stop

@section('content')
    <div class="row">
        <div class="col-12">
            @include('flash::message')

            <x-adminlte-card title="{{ $table_title }}" theme="default" icon="fas fa-sm fa-file-invoice-dollar" collapsible>
                <x-slot name="toolsSlot">
                    <form action="{{ route('payroll_summary.export') }}" method="post" class="d-inline">
                        @csrf
                        <input type="hidden" name="from_date" value="{{ $fromDate }}">
                        <input type="hidden" name="to_date" value="{{ $toDate }}">
                        <input type="hidden" name="department_id" value="{{ $departmentId }}">
                        <input type="hidden" name="branch_id" value="{{ $branchId }}">
                        <x-adminlte-button class="btn-sm btn-flat" type="submit" label="Export Excel" theme="primary" icon="fas fa-file-excel"/>
                    </form>
                </x-slot>

                <form method="get" action="{{ route('payroll_summary') }}" class="ap-filter-bar mb-3">
                    <div class="row align-items-end">
                        <div class="col-12 col-sm-6 col-md-3 mb-2 mb-md-0">
                            <label for="from_date" class="control-label">From Date</label>
                            <input id="from_date" type="date" name="from_date" value="{{ $fromDate }}" class="form-control tabular-nums @error('from_date') is-invalid @enderror">
                            @error('from_date')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-12 col-sm-6 col-md-3 mb-2 mb-md-0">
                            <label for="to_date" class="control-label">To Date</label>
                            <input id="to_date" type="date" name="to_date" value="{{ $toDate }}" class="form-control tabular-nums @error('to_date') is-invalid @enderror">
                            @error('to_date')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-12 col-sm-6 col-md-2 mb-2 mb-md-0">
                            <label for="department_id" class="control-label">Department</label>
                            <select id="department_id" name="department_id" class="form-control">
                                <option value="">All Departments</option>
                                @foreach ($departments as $department)
                                    <option value="{{ $department->id }}" {{ (string) $departmentId === (string) $department->id ? 'selected' : '' }}>
                                        {{ $department->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-md-2 mb-2 mb-md-0">
                            <label for="branch_id" class="control-label">Branch</label>
                            <select id="branch_id" name="branch_id" class="form-control">
                                <option value="">All Branches</option>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}" {{ (string) $branchId === (string) $branch->id ? 'selected' : '' }}>
                                        {{ $branch->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-2 d-flex" style="gap: 0.5rem;">
                            <button type="submit" class="btn btn-primary btn-flat flex-fill">
                                <i class="fas fa-filter mr-1"></i> Filter
                            </button>
                            <a href="{{ route('payroll_summary') }}" class="btn btn-default btn-flat" title="Reset filters">
                                <i class="fas fa-undo"></i>
                            </a>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-hover table-sm">
                        <thead>
                            <tr>
                                <th>Staff No</th>
                                <th>Full Name</th>
                                <th>Department</th>
                                <th>Branch</th>
                                <th>Status</th>
                                <th class="text-right">Sched.</th>
                                <th class="text-right">Present</th>
                                <th class="text-right">Late Cnt</th>
                                <th class="text-right">Late Mins</th>
                                <th class="text-right">Early Mins</th>
                                <th class="text-right">Absent</th>
                                <th class="text-right">Paid Lv</th>
                                <th class="text-right">Unpaid Lv</th>
                                <th class="text-right">Worked Hrs</th>
                                <th class="text-right">OT Hrs</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($summary as $row)
                                @php
                                    $empStatus = $row['employment_status'] ?? 'active';
                                    $statusClass = match ($empStatus) {
                                        'active' => 'ap-pill-success',
                                        'probation' => 'ap-pill-warning',
                                        'suspended', 'resigned' => 'ap-pill-danger',
                                        default => 'ap-pill-neutral',
                                    };
                                @endphp
                                <tr>
                                    <td class="tabular-nums font-weight-bold">{{ $row['people_no'] }}</td>
                                    <td>{{ $row['fullname'] }}</td>
                                    <td>{{ $row['department'] }}</td>
                                    <td>{{ $row['branch'] }}</td>
                                    <td>
                                        <span class="ap-pill {{ $statusClass }}">{{ ucfirst($empStatus) }}</span>
                                    </td>
                                    <td class="text-right tabular-nums">{{ $row['scheduled_days'] }}</td>
                                    <td class="text-right tabular-nums">{{ $row['present_days'] }}</td>
                                    <td class="text-right tabular-nums">{{ $row['late_count'] }}</td>
                                    <td class="text-right tabular-nums">{{ $row['late_minutes'] }}</td>
                                    <td class="text-right tabular-nums">{{ $row['early_leave_minutes'] }}</td>
                                    <td class="text-right tabular-nums">{{ $row['absent_days'] }}</td>
                                    <td class="text-right tabular-nums">{{ number_format((float) $row['paid_leave_days'], 2) }}</td>
                                    <td class="text-right tabular-nums">{{ number_format((float) $row['unpaid_leave_days'], 2) }}</td>
                                    <td class="text-right tabular-nums font-weight-bold">{{ number_format((float) $row['worked_hours'], 2) }}</td>
                                    <td class="text-right tabular-nums">{{ number_format((float) $row['overtime_hours'], 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="15" class="text-center text-muted py-4">
                                        No payroll summary records found for the selected period and filters.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-adminlte-card>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <x-adminlte-card title="Timesheet Matrix ({{ $fromDate }} to {{ $toDate }})" theme="default" icon="fas fa-sm fa-th" collapsible>
                <div class="d-flex flex-wrap align-items-center mb-3" style="gap: 0.5rem 1rem;">
                    <span class="text-muted small font-weight-bold">Legend:</span>
                    <span class="ap-pill ap-pill-success">P — Present</span>
                    <span class="ap-pill ap-pill-warning">L — Late</span>
                    <span class="ap-pill ap-pill-danger">A — Absent</span>
                    <span class="ap-pill ap-pill-neutral">LV — Leave</span>
                    <span class="ap-pill ap-pill-neutral">H — Holiday</span>
                    <span class="text-muted small">- Off / Unrecorded</span>
                </div>

                @if (empty($matrix['rows']))
                    <p class="text-muted small mb-0">No staff records match the selected filters.</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm mb-0">
                            <thead>
                                <tr>
                                    <th style="min-width: 180px;">Staff</th>
                                    @foreach ($matrix['dates'] as $dateStr)
                                        <th class="text-center tabular-nums" style="min-width: 48px;">
                                            {{ \Carbon\Carbon::parse($dateStr)->format('m/d') }}
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($matrix['rows'] as $matrixRow)
                                    @php $person = $matrixRow['person']; @endphp
                                    <tr>
                                        <td class="text-nowrap">
                                            <div class="font-weight-bold">{{ $person->fullname }}</div>
                                            <div class="text-muted small tabular-nums">{{ $person->people_no }}</div>
                                        </td>
                                        @foreach ($matrix['dates'] as $dateStr)
                                            @php
                                                $code = $matrixRow['cells'][$dateStr] ?? '-';
                                                $cellClass = match ($code) {
                                                    'P' => 'ap-pill-success',
                                                    'L' => 'ap-pill-warning',
                                                    'A' => 'ap-pill-danger',
                                                    'LV', 'H' => 'ap-pill-neutral',
                                                    default => '',
                                                };
                                            @endphp
                                            <td class="text-center align-middle">
                                                @if ($cellClass !== '')
                                                    <span class="ap-pill {{ $cellClass }}">{{ $code }}</span>
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-adminlte-card>
        </div>
    </div>
@stop
