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
        $hasOld = old('_token') !== null;
        $selectedWorkDays = array_map('intval', (array) ($hasOld ? old('work_days', []) : ($data->work_days ?? [])));
        $isOvernightChecked = $hasOld ? (bool) old('is_overnight') : (bool) $data->is_overnight;
        $isActiveChecked = $hasOld ? (bool) old('is_active') : (bool) $data->is_active;
    @endphp
    <div class="row">
        <div class="col-12">
            @include('flash::message')
            <form class="form" action="{{ route('shifts.update', $data->id) }}" method="post">
                @method('put')
                @csrf
                <x-adminlte-card title="{{ $table_title }} {{ $data->name }}" theme="default" icon="fas fa-sm fa-clock" collapsible>
                    <div class="row">
                        <div class="col-12 col-md-6">
                            <x-adminlte-input name="code" label="Shift Code" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->code }}" required enable-old-support/>
                            <x-adminlte-input name="name" label="Shift Name" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->name }}" required enable-old-support/>
                            <x-adminlte-input name="start_time" type="time" label="Start Time" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ substr((string) $data->start_time, 0, 5) }}" required enable-old-support/>
                            <x-adminlte-input name="end_time" type="time" label="End Time" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ substr((string) $data->end_time, 0, 5) }}" required enable-old-support/>

                            <div class="form-group row">
                                <label class="col-md-4 control-label">Overnight Shift</label>
                                <div class="col-md-8 d-flex align-items-center">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="is_overnight" name="is_overnight" value="1" {{ $isOvernightChecked ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="is_overnight">Crosses midnight to next day</label>
                                    </div>
                                    @error('is_overnight')
                                        <div class="text-danger small ml-2">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-md-4 control-label">Active</label>
                                <div class="col-md-8 d-flex align-items-center">
                                    <div class="custom-control custom-switch">
                                        <input type="hidden" name="is_active" value="0">
                                        <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" {{ $isActiveChecked ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="is_active">Shift is active for scheduling</label>
                                    </div>
                                    @error('is_active')
                                        <div class="text-danger small ml-2">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <x-adminlte-input name="grace_minutes" type="number" min="0" max="1440" label="Late Grace (mins)" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->grace_minutes }}" required enable-old-support/>
                            <x-adminlte-input name="early_leave_grace_minutes" type="number" min="0" max="1440" label="Early Leave Grace (mins)" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->early_leave_grace_minutes }}" required enable-old-support/>
                            <x-adminlte-input name="break_minutes" type="number" min="0" max="720" label="Break Duration (mins)" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->break_minutes }}" required enable-old-support/>
                            <x-adminlte-input name="overtime_threshold_minutes" type="number" min="0" max="1440" label="OT Threshold (mins)" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->overtime_threshold_minutes }}" required enable-old-support/>

                            <div class="form-group row">
                                <label class="col-md-4 control-label">Work Days <span class="text-danger">*</span></label>
                                <div class="col-md-8">
                                    <div class="d-flex flex-wrap" style="gap: 0.5rem 1rem;">
                                        @foreach ($weekdays as $dayNum => $dayLabel)
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox"
                                                    class="custom-control-input"
                                                    id="work_day_{{ $dayNum }}"
                                                    name="work_days[]"
                                                    value="{{ $dayNum }}"
                                                    {{ in_array($dayNum, $selectedWorkDays, true) ? 'checked' : '' }}>
                                                <label class="custom-control-label" for="work_day_{{ $dayNum }}">{{ $dayLabel }}</label>
                                            </div>
                                        @endforeach
                                    </div>
                                    @error('work_days')
                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                    @enderror
                                    @error('work_days.*')
                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                    <x-slot name="footerSlot">
                        <a href="{{ route('shifts') }}">
                            <x-adminlte-button class="btn-flat" label="{{ __('adminlte::adminlte.back') }}" theme="default" icon="fas fa-chevron-left"/>
                        </a>
                        <x-adminlte-button class="btn-flat" type="submit" label="Submit" theme="success" icon="fas fa-lg fa-save"/>
                    </x-slot>
                </x-adminlte-card>
            </form>
        </div>
    </div>
@stop
