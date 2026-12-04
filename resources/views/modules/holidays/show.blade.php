@extends('lapdash::page')

@section(config('adminlte.title'), 'AdminLTE')

@section('content_header')
    <h1 class="m-0 text-dark">{{ $title }}</h1>
@stop

@section('content')
    <div class="row">
        <div class="col-12">
            <x-adminlte-card title="{{ $table_title }}" theme="default" icon="fas fa-sm fa-calendar-day" collapsible>
                <div class="row">
                    <div class="col-12 col-md-6">
                        <x-adminlte-input name="name" label="Holiday Name" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->name }}" readonly/>
                        <x-adminlte-input name="holiday_date" label="Holiday Date" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->holiday_date?->format('Y-m-d') }}" readonly/>
                        <div class="form-group row">
                            <label class="col-md-4 control-label">Recurring</label>
                            <div class="col-md-8 d-flex align-items-center">
                                @if ($data->is_recurring)
                                    <span class="ap-pill ap-pill-success">Annual Recurring</span>
                                @else
                                    <span class="ap-pill ap-pill-neutral">One-Time</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <x-adminlte-input name="country_code" label="Country Code" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->country_code ?: 'All' }}" readonly/>
                        <x-adminlte-input name="state" label="State / Region" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->state ?: 'All' }}" readonly/>
                        <div class="form-group row">
                            <label class="col-md-4 control-label">Compensation</label>
                            <div class="col-md-8 d-flex align-items-center">
                                @if ($data->is_paid)
                                    <span class="ap-pill ap-pill-success">Paid Holiday</span>
                                @else
                                    <span class="ap-pill ap-pill-warning">Unpaid Holiday</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                <x-slot name="footerSlot">
                    <a href="{{ route('holidays') }}">
                        <x-adminlte-button class="btn-flat" label="{{ __('adminlte::adminlte.back') }}" theme="default" icon="fas fa-chevron-left"/>
                    </a>
                    <a href="{{ route('holidays.edit', $data->id) }}">
                        <x-adminlte-button class="btn-flat" label="Edit" theme="primary" icon="fas fa-edit"/>
                    </a>
                </x-slot>
            </x-adminlte-card>
        </div>
    </div>
@stop
