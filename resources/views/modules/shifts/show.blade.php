@extends('lapdash::page')

@section(config('adminlte.title'), 'AdminLTE')

@section('content_header')
    <h1 class="m-0 text-dark">{{ $title }}</h1>
@stop

@section('content')
    @php
        $weekdays = [
            1 => 'Mon',
            2 => 'Tue',
            3 => 'Wed',
            4 => 'Thu',
            5 => 'Fri',
            6 => 'Sat',
            7 => 'Sun',
        ];
        $workDays = array_map('intval', (array) ($data->work_days ?? []));
    @endphp
    <div class="row">
        <div class="col-12">
            <x-adminlte-card title="{{ $table_title }}" theme="default" icon="fas fa-sm fa-clock" collapsible>
                <div class="row">
                    <div class="col-12 col-md-6">
                        <x-adminlte-input name="code" label="Shift Code" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->code }}" readonly/>
                        <x-adminlte-input name="name" label="Shift Name" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->name }}" readonly/>
                        <x-adminlte-input name="schedule" label="Schedule Window" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ substr((string) $data->start_time, 0, 5) }} - {{ substr((string) $data->end_time, 0, 5) }}" readonly/>

                        <div class="form-group row">
                            <label class="col-md-4 control-label">Schedule Type</label>
                            <div class="col-md-8 d-flex align-items-center" style="gap: 0.5rem;">
                                @if ($data->is_overnight)
                                    <span class="ap-pill ap-pill-warning">Overnight</span>
                                @else
                                    <span class="ap-pill ap-pill-neutral">Same-Day</span>
                                @endif
                                @if ($data->is_active)
                                    <span class="ap-pill ap-pill-success">Active</span>
                                @else
                                    <span class="ap-pill ap-pill-neutral">Inactive</span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row">
                            <label class="col-md-4 control-label">Work Days</label>
                            <div class="col-md-8 d-flex flex-wrap align-items-center" style="gap: 0.4rem;">
                                @foreach ($weekdays as $dayNum => $dayLabel)
                                    <span class="ap-pill {{ in_array($dayNum, $workDays, true) ? 'ap-pill-success' : 'ap-pill-neutral' }}">
                                        {{ $dayLabel }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <x-adminlte-input name="grace_minutes" label="Late Grace" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->grace_minutes }} mins" readonly/>
                        <x-adminlte-input name="early_leave_grace_minutes" label="Early Leave Grace" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->early_leave_grace_minutes }} mins" readonly/>
                        <x-adminlte-input name="break_minutes" label="Unpaid Break" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->break_minutes }} mins" readonly/>
                        <x-adminlte-input name="overtime_threshold_minutes" label="OT Threshold" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->overtime_threshold_minutes }} mins" readonly/>
                    </div>
                </div>
                <x-slot name="footerSlot">
                    <a href="{{ route('shifts') }}">
                        <x-adminlte-button class="btn-flat" label="{{ __('adminlte::adminlte.back') }}" theme="default" icon="fas fa-chevron-left"/>
                    </a>
                    <a href="{{ route('shifts.edit', $data->id) }}">
                        <x-adminlte-button class="btn-flat" label="Edit" theme="primary" icon="fas fa-edit"/>
                    </a>
                </x-slot>
            </x-adminlte-card>
        </div>
    </div>
@stop
