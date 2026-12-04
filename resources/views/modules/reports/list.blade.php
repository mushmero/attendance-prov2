@extends('lapdash::page')

@section(config('adminlte.title'), 'AdminLTE')

@section('content_header')
    <h1 class="m-0 text-dark">{{ $title }}</h1>
@stop
@section('plugins.BsDatepicker', true)

@section('content')
    @php
        $selectedFilter = old('filter', $filters['filter'] ?? 'All');
        $selectedFromDate = old('fromDate', $filters['fromDate'] ?? '');
        $selectedToDate = old('toDate', $filters['toDate'] ?? '');
        $selectedBranchId = old('branch_id', $filters['branch_id'] ?? '');
        $selectedDepartmentId = old('department_id', $filters['department_id'] ?? '');
        $selectedUnitId = old('unit_id', $filters['unit_id'] ?? '');
        $selectedShiftId = old('shift_id', $filters['shift_id'] ?? '');
        $selectedStatus = old('status', $filters['status'] ?? '');
        $selectedClockMethod = old('clock_method', $filters['clock_method'] ?? '');

        $totalRecords = (int) ($kpis['total_records'] ?? 0);
        $onTimeCount = (int) ($kpis['on_time'] ?? 0);
        $lateOrAbsentCount = (int) ($kpis['late_or_absent'] ?? 0);
        $totalOtHours = (float) ($kpis['total_ot_hours'] ?? 0);

        $exportHiddenFields = [
            'report_type' => $activeReportType,
            'filter' => $selectedFilter,
            'fromDate' => $selectedFromDate,
            'toDate' => $selectedToDate,
            'branch_id' => $selectedBranchId,
            'department_id' => $selectedDepartmentId,
            'unit_id' => $selectedUnitId,
            'shift_id' => $selectedShiftId,
            'status' => $selectedStatus,
            'clock_method' => $selectedClockMethod,
        ];
    @endphp

    @if ($errors->any())
        <div class="alert alert-danger alert-important mb-3" role="alert">
            <div class="font-weight-bold mb-1">
                <i class="fas fa-exclamation-triangle mr-1" aria-hidden="true"></i>
                Please check the selected report filters:
            </div>
            <ul class="mb-0 pl-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <nav aria-label="Report types" class="mb-3">
        <ul class="nav nav-pills flex-wrap">
            @foreach ($reportTypes as $key => $label)
                @php
                    $isActive = $activeReportType === $key;
                    $tabUrl = route('reports', array_merge(request()->except('page'), ['report_type' => $key]));
                @endphp
                <li class="nav-item mr-1 mb-1">
                    <a
                        href="{{ $tabUrl }}"
                        class="nav-link {{ $isActive ? 'active' : 'bg-white border text-dark' }}"
                        @if ($isActive) aria-current="page" @endif
                    >
                        {{ $label }}
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    <div class="row">
        <div class="col-12 col-sm-6 col-xl-3 mb-3">
            <div class="ap-kpi-card">
                <div class="ap-kpi-header">
                    <h2 class="ap-kpi-title">Total Records</h2>
                    <span class="ap-kpi-icon" aria-hidden="true">
                        <i class="fas fa-database"></i>
                    </span>
                </div>
                <div class="ap-kpi-metrics">
                    <div class="ap-kpi-metric">
                        <span class="ap-pill ap-pill-neutral">Dataset</span>
                        <span class="ap-kpi-value tabular-nums">{{ number_format($totalRecords) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3 mb-3">
            <div class="ap-kpi-card">
                <div class="ap-kpi-header">
                    <h2 class="ap-kpi-title">On-Time / Normal</h2>
                    <span class="ap-kpi-icon" aria-hidden="true">
                        <i class="fas fa-check-circle"></i>
                    </span>
                </div>
                <div class="ap-kpi-metrics">
                    <div class="ap-kpi-metric">
                        <span class="ap-pill ap-pill-success">Normal</span>
                        <span class="ap-kpi-value tabular-nums">{{ number_format($onTimeCount) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3 mb-3">
            <div class="ap-kpi-card">
                <div class="ap-kpi-header">
                    <h2 class="ap-kpi-title">Late / Absent</h2>
                    <span class="ap-kpi-icon" aria-hidden="true">
                        <i class="fas fa-exclamation-circle"></i>
                    </span>
                </div>
                <div class="ap-kpi-metrics">
                    <div class="ap-kpi-metric">
                        <span class="ap-pill {{ $lateOrAbsentCount > 0 ? 'ap-pill-danger' : 'ap-pill-warning' }}">
                            {{ $lateOrAbsentCount > 0 ? 'Attention' : 'None Flagged' }}
                        </span>
                        <span class="ap-kpi-value tabular-nums">{{ number_format($lateOrAbsentCount) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3 mb-3">
            <div class="ap-kpi-card">
                <div class="ap-kpi-header">
                    <h2 class="ap-kpi-title">Total OT Hours</h2>
                    <span class="ap-kpi-icon" aria-hidden="true">
                        <i class="fas fa-clock"></i>
                    </span>
                </div>
                <div class="ap-kpi-metrics">
                    <div class="ap-kpi-metric">
                        <span class="ap-pill ap-pill-primary">Overtime</span>
                        <span class="ap-kpi-value tabular-nums">{{ number_format($totalOtHours, 2) }} hrs</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <x-adminlte-card title="{{ $table_title }}" theme="default" icon="fas fa-sm fa-file" collapsible>
                <x-slot name="toolsSlot">
                    @if (auth()->user()?->can('reports.export'))
                        <div class="d-inline-flex align-items-center flex-wrap">
                            <form method="POST" action="{{ route('reports.export') }}" class="d-inline-block mr-1">
                                @csrf
                                @foreach ($exportHiddenFields as $fieldName => $fieldValue)
                                    @if ($fieldValue !== null && $fieldValue !== '')
                                        <input type="hidden" name="{{ $fieldName }}" value="{{ $fieldValue }}">
                                    @endif
                                @endforeach
                                <input type="hidden" name="format" value="xlsx">
                                <button type="submit" class="btn btn-sm btn-primary">
                                    <i class="fas fa-file-excel mr-1" aria-hidden="true"></i> XLSX
                                </button>
                            </form>

                            <form method="POST" action="{{ route('reports.export') }}" class="d-inline-block">
                                @csrf
                                @foreach ($exportHiddenFields as $fieldName => $fieldValue)
                                    @if ($fieldValue !== null && $fieldValue !== '')
                                        <input type="hidden" name="{{ $fieldName }}" value="{{ $fieldValue }}">
                                    @endif
                                @endforeach
                                <input type="hidden" name="format" value="csv">
                                <button type="submit" class="btn btn-sm btn-outline-secondary">
                                    <i class="fas fa-file-csv mr-1" aria-hidden="true"></i> CSV
                                </button>
                            </form>
                        </div>
                    @endif
                </x-slot>

                <form method="GET" action="{{ route('reports') }}" id="attendanceForm" class="ap-filter-bar">
                    <input type="hidden" name="report_type" value="{{ $activeReportType }}">

                    <div class="row align-items-end">
                        <div class="col-12 col-sm-6 col-md-4 col-lg-3 mb-2">
                            <x-adminlte-select2 id="filter" name="filter" label="Date Range" fgroup-class="mb-0" igroup-size="md" enable-old-support>
                                @foreach ($range as $single)
                                    <option value="{{ $single }}" {{ $selectedFilter === $single ? 'selected' : '' }}>{{ $single }}</option>
                                @endforeach
                            </x-adminlte-select2>
                        </div>

                        <div class="col-12 col-sm-6 col-md-8 col-lg-6 mb-2 customDate {{ $selectedFilter === 'Custom' ? '' : 'd-none' }}">
                            <div class="row">
                                <div class="col-12 col-sm-6 mb-2 mb-sm-0">
                                    <div class="form-group mb-0">
                                        <label for="fromDate" class="control-label">From</label>
                                        <div class="input-group date">
                                            <input id="fromDate" type="text" name="fromDate" class="form-control filterdate" value="{{ $selectedFromDate }}" placeholder="YYYY-MM-DD" autocomplete="off">
                                            <div class="input-group-append">
                                                <span class="input-group-text">
                                                    <i class="fas fa-calendar" aria-hidden="true"></i>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <div class="form-group mb-0">
                                        <label for="toDate" class="control-label">To</label>
                                        <div class="input-group date">
                                            <input id="toDate" type="text" name="toDate" class="form-control filterdate" value="{{ $selectedToDate }}" placeholder="YYYY-MM-DD" autocomplete="off">
                                            <div class="input-group-append">
                                                <span class="input-group-text">
                                                    <i class="fas fa-calendar" aria-hidden="true"></i>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-sm-6 col-md-4 col-lg-3 mb-2">
                            <div class="form-group mb-0">
                                <label for="branch_id" class="control-label">Branch</label>
                                <select id="branch_id" name="branch_id" class="form-control">
                                    <option value="">All Branches</option>
                                    @foreach ($branches as $branch)
                                        <option value="{{ $branch->id }}" {{ (string) $selectedBranchId === (string) $branch->id ? 'selected' : '' }}>
                                            {{ $branch->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="col-12 col-sm-6 col-md-4 col-lg-3 mb-2">
                            <div class="form-group mb-0">
                                <label for="department_id" class="control-label">Department</label>
                                <select id="department_id" name="department_id" class="form-control">
                                    <option value="">All Departments</option>
                                    @foreach ($departments as $department)
                                        <option value="{{ $department->id }}" {{ (string) $selectedDepartmentId === (string) $department->id ? 'selected' : '' }}>
                                            {{ $department->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="col-12 col-sm-6 col-md-4 col-lg-3 mb-2">
                            <div class="form-group mb-0">
                                <label for="unit_id" class="control-label">Unit</label>
                                <select id="unit_id" name="unit_id" class="form-control">
                                    <option value="">All Units</option>
                                    @foreach ($units as $unit)
                                        <option value="{{ $unit->id }}" {{ (string) $selectedUnitId === (string) $unit->id ? 'selected' : '' }}>
                                            {{ $unit->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="col-12 col-sm-6 col-md-4 col-lg-3 mb-2">
                            <div class="form-group mb-0">
                                <label for="shift_id" class="control-label">Shift</label>
                                <select id="shift_id" name="shift_id" class="form-control">
                                    <option value="">All Shifts</option>
                                    @foreach ($shifts as $shift)
                                        <option value="{{ $shift->id }}" {{ (string) $selectedShiftId === (string) $shift->id ? 'selected' : '' }}>
                                            {{ $shift->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="col-12 col-sm-6 col-md-4 col-lg-3 mb-2">
                            <div class="form-group mb-0">
                                <label for="status" class="control-label">Status</label>
                                <select id="status" name="status" class="form-control">
                                    <option value="">All Statuses</option>
                                    @foreach ($statuses as $statusOption)
                                        <option value="{{ $statusOption }}" {{ (string) $selectedStatus === (string) $statusOption ? 'selected' : '' }}>
                                            {{ ucfirst(str_replace('_', ' ', $statusOption)) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="col-12 col-sm-6 col-md-4 col-lg-3 mb-2">
                            <div class="form-group mb-0">
                                <label for="clock_method" class="control-label">Clock Method</label>
                                <select id="clock_method" name="clock_method" class="form-control">
                                    <option value="">All Methods</option>
                                    @foreach ($clockMethods as $methodOption)
                                        <option value="{{ $methodOption }}" {{ (string) $selectedClockMethod === (string) $methodOption ? 'selected' : '' }}>
                                            {{ strtoupper(str_replace('_', ' ', $methodOption)) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="col-12 col-md-8 col-lg-6 mb-2 d-flex align-items-center flex-wrap">
                            <button type="submit" class="btn btn-primary mr-2">
                                <i class="fas fa-filter mr-1" aria-hidden="true"></i> Apply Filters
                            </button>
                            <a href="{{ route('reports', ['report_type' => $activeReportType]) }}" class="btn btn-outline-secondary">
                                <i class="fas fa-undo mr-1" aria-hidden="true"></i> Reset
                            </a>
                        </div>
                    </div>
                </form>

                <x-adminlte-datatable id="attendanceReport" :heads="$heads" :config="$config" striped hoverable compressed />
            </x-adminlte-card>
        </div>
    </div>
@stop
