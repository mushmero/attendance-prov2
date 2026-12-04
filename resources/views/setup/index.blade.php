@extends('lapdash::master')

@section('title', 'Initial Environment Setup')

@section('classes_body'){{ 'ap-setup-page' }}@stop

@section('body')
    @php
        $selectedWorkDays = old('_token') !== null
            ? array_map('strval', (array) old('work_days', []))
            : array_map('strval', (array) ($defaults['work_days'] ?? [1, 2, 3, 4, 5]));

        $weekdays = [
            1 => 'Mon',
            2 => 'Tue',
            3 => 'Wed',
            4 => 'Thu',
            5 => 'Fri',
            6 => 'Sat',
            7 => 'Sun',
        ];
    @endphp

    <div class="ap-setup-shell">
        {{-- Top Header --}}
        <header class="ap-setup-topbar">
            <div class="ap-brand-mark">
                @if (config('adminlte.auth_logo.enabled', false))
                    <img src="{{ asset(config('adminlte.auth_logo.img.path')) }}"
                         alt="{{ config('adminlte.auth_logo.img.alt') }}"
                         class="ap-brand-logo {{ config('adminlte.auth_logo.img.class', '') }}">
                @else
                    <img src="{{ asset(config('adminlte.logo_img')) }}"
                         alt="{{ config('adminlte.logo_img_alt') }}"
                         class="ap-brand-logo">
                @endif
                <div>
                    <div class="ap-brand-title">{!! config('adminlte.title') !!}</div>
                    <div class="ap-brand-subtitle">First-Run Configuration Wizard</div>
                </div>
            </div>

            <div class="ap-setup-topbar-actions">
                <span class="ap-pill ap-pill-primary">
                    <i class="fas fa-sliders-h" aria-hidden="true"></i>
                    Initial Environment Setup
                </span>

                <form action="{{ route('logout') }}" method="POST" class="mb-0">
                    @csrf
                    <button type="submit" class="btn btn-default btn-sm font-weight-semibold">
                        <i class="fas fa-sign-out-alt mr-1" aria-hidden="true"></i>
                        Sign Out
                    </button>
                </form>
            </div>
        </header>

        {{-- Validation Error Summary Banner --}}
        @if ($errors->any())
            <div class="alert alert-danger mb-3" role="alert">
                <div class="d-flex align-items-start">
                    <i class="fas fa-exclamation-circle mt-1 mr-2" aria-hidden="true"></i>
                    <div>
                        <strong class="d-block mb-1">Please review the highlighted fields below:</strong>
                        <ul class="mb-0 pl-3 small">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <form action="{{ route('setup.store') }}" method="POST">
            @csrf

            {{-- 1. Organization & Primary Branch --}}
            <section class="card ap-setup-card">
                <div class="ap-setup-card-header">
                    <span class="ap-setup-step-badge" aria-hidden="true">1</span>
                    <div>
                        <h2 class="ap-setup-section-title">Organization &amp; Primary Branch</h2>
                        <p class="ap-setup-section-desc">Set your organization name, primary branch details, and default timezone.</p>
                    </div>
                </div>
                <div class="ap-setup-card-body">
                    <div class="row">
                        <div class="col-12 col-md-6">
                            <div class="form-group">
                                <label for="company_name" class="ap-setup-label">Company Name</label>
                                <input
                                    id="company_name"
                                    type="text"
                                    name="company_name"
                                    maxlength="150"
                                    class="form-control @error('company_name') is-invalid @enderror"
                                    value="{{ old('company_name', $defaults['company_name']) }}"
                                    placeholder="e.g. Acme Attendance Corp"
                                >
                                @error('company_name')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <div class="form-group">
                                <label for="branch_timezone" class="ap-setup-label">
                                    Branch Timezone <span class="text-danger">*</span>
                                </label>
                                <select
                                    id="branch_timezone"
                                    name="branch_timezone"
                                    class="form-control custom-select @error('branch_timezone') is-invalid @enderror"
                                    required
                                >
                                    @foreach ($timezones as $tz)
                                        <option value="{{ $tz }}" @selected(old('branch_timezone', $defaults['branch_timezone']) === $tz)>
                                            {{ $tz }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('branch_timezone')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <div class="form-group">
                                <label for="branch_code" class="ap-setup-label">
                                    Branch Code <span class="text-danger">*</span>
                                </label>
                                <input
                                    id="branch_code"
                                    type="text"
                                    name="branch_code"
                                    maxlength="50"
                                    class="form-control text-uppercase @error('branch_code') is-invalid @enderror"
                                    value="{{ old('branch_code', $defaults['branch_code']) }}"
                                    placeholder="e.g. HQ"
                                    required
                                >
                                @error('branch_code')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <div class="form-group">
                                <label for="branch_name" class="ap-setup-label">
                                    Branch Name <span class="text-danger">*</span>
                                </label>
                                <input
                                    id="branch_name"
                                    type="text"
                                    name="branch_name"
                                    maxlength="100"
                                    class="form-control @error('branch_name') is-invalid @enderror"
                                    value="{{ old('branch_name', $defaults['branch_name']) }}"
                                    placeholder="e.g. Headquarters"
                                    required
                                >
                                @error('branch_name')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="form-group mb-0">
                                <label for="branch_address" class="ap-setup-label">Branch Address</label>
                                <input
                                    id="branch_address"
                                    type="text"
                                    name="branch_address"
                                    maxlength="255"
                                    class="form-control @error('branch_address') is-invalid @enderror"
                                    value="{{ old('branch_address', $defaults['branch_address']) }}"
                                    placeholder="Optional street address or location note"
                                >
                                @error('branch_address')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- 2. Initial Structure --}}
            <section class="card ap-setup-card">
                <div class="ap-setup-card-header">
                    <span class="ap-setup-step-badge" aria-hidden="true">2</span>
                    <div>
                        <h2 class="ap-setup-section-title">Initial Structure</h2>
                        <p class="ap-setup-section-desc">Create the starting department, unit, and staff level for employee onboarding.</p>
                    </div>
                </div>
                <div class="ap-setup-card-body">
                    <div class="row">
                        <div class="col-12 col-md-6">
                            <div class="form-group">
                                <label for="department_name" class="ap-setup-label">
                                    Department Name <span class="text-danger">*</span>
                                </label>
                                <input
                                    id="department_name"
                                    type="text"
                                    name="department_name"
                                    maxlength="100"
                                    class="form-control @error('department_name') is-invalid @enderror"
                                    value="{{ old('department_name', $defaults['department_name']) }}"
                                    required
                                >
                                @error('department_name')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <div class="form-group">
                                <label for="department_tag" class="ap-setup-label">
                                    Department Tag <span class="text-danger">*</span>
                                </label>
                                <input
                                    id="department_tag"
                                    type="text"
                                    name="department_tag"
                                    maxlength="50"
                                    class="form-control text-uppercase @error('department_tag') is-invalid @enderror"
                                    value="{{ old('department_tag', $defaults['department_tag']) }}"
                                    required
                                >
                                @error('department_tag')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <div class="form-group">
                                <label for="unit_name" class="ap-setup-label">
                                    Unit Name <span class="text-danger">*</span>
                                </label>
                                <input
                                    id="unit_name"
                                    type="text"
                                    name="unit_name"
                                    maxlength="100"
                                    class="form-control @error('unit_name') is-invalid @enderror"
                                    value="{{ old('unit_name', $defaults['unit_name']) }}"
                                    required
                                >
                                @error('unit_name')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <div class="form-group">
                                <label for="unit_tag" class="ap-setup-label">
                                    Unit Tag <span class="text-danger">*</span>
                                </label>
                                <input
                                    id="unit_tag"
                                    type="text"
                                    name="unit_tag"
                                    maxlength="50"
                                    class="form-control text-uppercase @error('unit_tag') is-invalid @enderror"
                                    value="{{ old('unit_tag', $defaults['unit_tag']) }}"
                                    required
                                >
                                @error('unit_tag')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <div class="form-group mb-md-0">
                                <label for="level_name" class="ap-setup-label">
                                    Level Name <span class="text-danger">*</span>
                                </label>
                                <input
                                    id="level_name"
                                    type="text"
                                    name="level_name"
                                    maxlength="100"
                                    class="form-control @error('level_name') is-invalid @enderror"
                                    value="{{ old('level_name', $defaults['level_name']) }}"
                                    required
                                >
                                @error('level_name')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <div class="form-group mb-0">
                                <label for="level_tag" class="ap-setup-label">
                                    Level Tag <span class="text-danger">*</span>
                                </label>
                                <input
                                    id="level_tag"
                                    type="text"
                                    name="level_tag"
                                    maxlength="50"
                                    class="form-control text-uppercase @error('level_tag') is-invalid @enderror"
                                    value="{{ old('level_tag', $defaults['level_tag']) }}"
                                    required
                                >
                                @error('level_tag')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- 3. Default Shift & Attendance Rules --}}
            <section class="card ap-setup-card">
                <div class="ap-setup-card-header">
                    <span class="ap-setup-step-badge" aria-hidden="true">3</span>
                    <div>
                        <h2 class="ap-setup-section-title">Default Shift &amp; Attendance Rules</h2>
                        <p class="ap-setup-section-desc">Define standard working hours, clock-in cutoff, grace period, and active workdays.</p>
                    </div>
                </div>
                <div class="ap-setup-card-body">
                    <div class="row">
                        <div class="col-12 col-md-6">
                            <div class="form-group">
                                <label for="shift_code" class="ap-setup-label">
                                    Shift Code <span class="text-danger">*</span>
                                </label>
                                <input
                                    id="shift_code"
                                    type="text"
                                    name="shift_code"
                                    maxlength="50"
                                    class="form-control text-uppercase @error('shift_code') is-invalid @enderror"
                                    value="{{ old('shift_code', $defaults['shift_code']) }}"
                                    required
                                >
                                @error('shift_code')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <div class="form-group">
                                <label for="shift_name" class="ap-setup-label">
                                    Shift Name <span class="text-danger">*</span>
                                </label>
                                <input
                                    id="shift_name"
                                    type="text"
                                    name="shift_name"
                                    maxlength="100"
                                    class="form-control @error('shift_name') is-invalid @enderror"
                                    value="{{ old('shift_name', $defaults['shift_name']) }}"
                                    required
                                >
                                @error('shift_name')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <div class="form-group">
                                <label for="start_time" class="ap-setup-label">
                                    Start Time <span class="text-danger">*</span>
                                </label>
                                <input
                                    id="start_time"
                                    type="time"
                                    name="start_time"
                                    class="form-control tabular-nums @error('start_time') is-invalid @enderror"
                                    value="{{ old('start_time', $defaults['start_time']) }}"
                                    required
                                >
                                @error('start_time')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <div class="form-group">
                                <label for="end_time" class="ap-setup-label">
                                    End Time <span class="text-danger">*</span>
                                </label>
                                <input
                                    id="end_time"
                                    type="time"
                                    name="end_time"
                                    class="form-control tabular-nums @error('end_time') is-invalid @enderror"
                                    value="{{ old('end_time', $defaults['end_time']) }}"
                                    required
                                >
                                @error('end_time')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <div class="form-group">
                                <label for="clock_in_time_limit" class="ap-setup-label">Clock-In Time Limit</label>
                                <input
                                    id="clock_in_time_limit"
                                    type="time"
                                    step="1"
                                    name="clock_in_time_limit"
                                    class="form-control tabular-nums @error('clock_in_time_limit') is-invalid @enderror"
                                    value="{{ old('clock_in_time_limit', $defaults['clock_in_time_limit']) }}"
                                >
                                @error('clock_in_time_limit')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <div class="form-group">
                                <label for="grace_minutes" class="ap-setup-label">
                                    Grace Period (Minutes) <span class="text-danger">*</span>
                                </label>
                                <input
                                    id="grace_minutes"
                                    type="number"
                                    name="grace_minutes"
                                    min="0"
                                    max="1440"
                                    class="form-control tabular-nums @error('grace_minutes') is-invalid @enderror"
                                    value="{{ old('grace_minutes', $defaults['grace_minutes']) }}"
                                    required
                                >
                                @error('grace_minutes')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <div class="form-group">
                                <label for="break_minutes" class="ap-setup-label">
                                    Break Duration (Minutes) <span class="text-danger">*</span>
                                </label>
                                <input
                                    id="break_minutes"
                                    type="number"
                                    name="break_minutes"
                                    min="0"
                                    max="720"
                                    class="form-control tabular-nums @error('break_minutes') is-invalid @enderror"
                                    value="{{ old('break_minutes', $defaults['break_minutes']) }}"
                                    required
                                >
                                @error('break_minutes')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <div class="form-group">
                                <label for="overtime_threshold_minutes" class="ap-setup-label">
                                    Overtime Threshold (Minutes) <span class="text-danger">*</span>
                                </label>
                                <input
                                    id="overtime_threshold_minutes"
                                    type="number"
                                    name="overtime_threshold_minutes"
                                    min="0"
                                    max="1440"
                                    class="form-control tabular-nums @error('overtime_threshold_minutes') is-invalid @enderror"
                                    value="{{ old('overtime_threshold_minutes', $defaults['overtime_threshold_minutes']) }}"
                                    required
                                >
                                @error('overtime_threshold_minutes')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="form-group mb-0">
                                <span class="ap-setup-label">
                                    Work Days <span class="text-danger">*</span>
                                </span>
                                <div class="ap-workdays-grid" role="group" aria-label="Work Days">
                                    @foreach ($weekdays as $dayValue => $dayLabel)
                                        <label class="ap-perm-check" for="work_day_{{ $dayValue }}">
                                            <input
                                                id="work_day_{{ $dayValue }}"
                                                type="checkbox"
                                                name="work_days[]"
                                                value="{{ $dayValue }}"
                                                class="ap-perm-input"
                                                @checked(in_array((string) $dayValue, $selectedWorkDays, true))
                                            >
                                            <span class="ap-perm-pill">{{ $dayLabel }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('work_days')
                                    <div class="text-danger small font-weight-semibold mt-2" role="alert">
                                        {{ $message }}
                                    </div>
                                @enderror
                                @error('work_days.*')
                                    <div class="text-danger small font-weight-semibold mt-2" role="alert">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- 4. Default Leave Entitlements & Permissions --}}
            <section class="card ap-setup-card">
                <div class="ap-setup-card-header">
                    <span class="ap-setup-step-badge" aria-hidden="true">4</span>
                    <div>
                        <h2 class="ap-setup-section-title">Default Leave Entitlements &amp; Permissions</h2>
                        <p class="ap-setup-section-desc">Configure baseline annual and medical leave days and initialize role permissions.</p>
                    </div>
                </div>
                <div class="ap-setup-card-body">
                    <div class="row">
                        <div class="col-12 col-md-6">
                            <div class="form-group">
                                <label for="annual_leave_days" class="ap-setup-label">Annual Leave Days (Per Year)</label>
                                <input
                                    id="annual_leave_days"
                                    type="number"
                                    name="annual_leave_days"
                                    step="0.5"
                                    min="0"
                                    max="366"
                                    class="form-control tabular-nums @error('annual_leave_days') is-invalid @enderror"
                                    value="{{ old('annual_leave_days', $defaults['annual_leave_days']) }}"
                                >
                                @error('annual_leave_days')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <div class="form-group">
                                <label for="medical_leave_days" class="ap-setup-label">Medical Leave Days (Per Year)</label>
                                <input
                                    id="medical_leave_days"
                                    type="number"
                                    name="medical_leave_days"
                                    step="0.5"
                                    min="0"
                                    max="366"
                                    class="form-control tabular-nums @error('medical_leave_days') is-invalid @enderror"
                                    value="{{ old('medical_leave_days', $defaults['medical_leave_days']) }}"
                                >
                                @error('medical_leave_days')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="ap-setup-info-banner">
                                <i class="fas fa-shield-alt" aria-hidden="true"></i>
                                <div>
                                    <strong class="d-block mb-1">Automatic Permission Sync</strong>
                                    All application route and system permissions will be generated and synced to the
                                    <strong>Superadmin</strong> role automatically when setup completes.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Footer --}}
            <footer class="ap-setup-footer">
                <div class="ap-setup-lock-note">
                    <i class="fas fa-lock" aria-hidden="true"></i>
                    <span>One-time setup — this screen locks permanently after completion.</span>
                </div>
                <button type="submit" class="btn btn-primary font-weight-semibold px-4 py-2">
                    <i class="fas fa-rocket mr-2" aria-hidden="true"></i>
                    Complete Setup &amp; Launch App
                </button>
            </footer>
        </form>
    </div>
@stop
