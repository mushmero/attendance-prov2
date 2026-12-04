@extends('lapdash::page')

@section(config('adminlte.title'), 'AdminLTE')

@section('content_header')
    <h1 class="m-0 text-dark">{{ $title }}</h1>
@stop

@section('content')
    <div class="row">
        <div class="col-12">
            <x-adminlte-card title="{{ $table_title }}" theme="default" icon="fas fa-sm fa-calendar-check" collapsible>
                <div class="row">
                    <div class="col-12 col-md-6">
                        <x-adminlte-input name="code" label="Leave Code" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->code }}" readonly/>
                        <x-adminlte-input name="name" label="Leave Name" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->name }}" readonly/>
                        <x-adminlte-input name="default_days_per_year" label="Days / Year" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ number_format((float) $data->default_days_per_year, 2) }}" readonly/>
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="form-group row">
                            <label class="col-md-4 control-label">Paid Leave</label>
                            <div class="col-md-8 d-flex align-items-center">
                                <span class="ap-pill {{ $data->is_paid ? 'ap-pill-success' : 'ap-pill-neutral' }}">
                                    {{ $data->is_paid ? 'Paid' : 'Unpaid' }}
                                </span>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label class="col-md-4 control-label">Attachment</label>
                            <div class="col-md-8 d-flex align-items-center">
                                <span class="ap-pill {{ $data->requires_attachment ? 'ap-pill-warning' : 'ap-pill-neutral' }}">
                                    {{ $data->requires_attachment ? 'Required' : 'Optional' }}
                                </span>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label class="col-md-4 control-label">Status</label>
                            <div class="col-md-8 d-flex align-items-center">
                                <span class="ap-pill {{ $data->is_active ? 'ap-pill-success' : 'ap-pill-neutral' }}">
                                    {{ $data->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                <x-slot name="footerSlot">
                    <a href="{{ route('leave_types') }}">
                        <x-adminlte-button class="btn-flat" label="{{ __('adminlte::adminlte.back') }}" theme="default" icon="fas fa-chevron-left"/>
                    </a>
                    <a href="{{ route('leave_types.edit', $data->id) }}">
                        <x-adminlte-button class="btn-flat" label="Edit" theme="primary" icon="fas fa-edit"/>
                    </a>
                </x-slot>
            </x-adminlte-card>
        </div>
    </div>
@stop
