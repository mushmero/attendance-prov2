@extends('lapdash::page')

@section(config('adminlte.title'), 'AdminLTE')

@section('content_header')
    <h1 class="m-0 text-dark">{{ $title }}</h1>
@stop

@section('content')
    <div class="row">
        <div class="col-12">
            <x-adminlte-card title="{{ $table_title }}" theme="default" icon="fas fa-sm fa-code-branch" collapsible>
                <div class="row">
                    <div class="col-12 col-md-6">
                        <x-adminlte-input name="code" label="Branch Code" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->code }}" readonly/>
                        <x-adminlte-input name="name" label="Branch Name" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->name }}" readonly/>
                        <x-adminlte-input name="address" label="Address" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->address ?? '-' }}" readonly/>
                        <x-adminlte-input name="timezone" label="Timezone" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->timezone }}" readonly/>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="form-group row">
                            <label class="col-md-4 control-label">Status</label>
                            <div class="col-md-8 d-flex align-items-center">
                                @if ($data->is_active)
                                    <span class="ap-pill ap-pill-success">Active</span>
                                @else
                                    <span class="ap-pill ap-pill-danger">Inactive</span>
                                @endif
                            </div>
                        </div>
                        <x-adminlte-input name="people_count" label="Assigned Staff" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->people_count ?? 0 }}" readonly/>
                        <x-adminlte-input name="coordinates" label="Coordinates (Lat, Lng)" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ ($data->latitude !== null && $data->longitude !== null) ? $data->latitude . ', ' . $data->longitude : '-' }}" readonly/>
                        <x-adminlte-input name="geofence_radius_meters" label="Geofence Radius" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->hasGeofence() ? $data->geofence_radius_meters . ' m' : 'Not configured' }}" readonly/>
                    </div>
                </div>
                <x-slot name="footerSlot">
                    <a href="{{ route('branches') }}">
                        <x-adminlte-button class="btn-flat" label="{{ __('adminlte::adminlte.back') }}" theme="default" icon="fas fa-chevron-left"/>
                    </a>
                    <a href="{{ route('branches.edit', $data->id) }}">
                        <x-adminlte-button class="btn-flat" label="Edit" theme="primary" icon="fas fa-pen"/>
                    </a>
                </x-slot>
            </x-adminlte-card>
        </div>
    </div>
@stop
