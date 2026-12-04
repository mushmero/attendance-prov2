@extends('lapdash::page')

@section(config('adminlte.title'), 'AdminLTE')

@section('content_header')
    <h1 class="m-0 text-dark">Permissions Management</h1>
@stop

@section('content')
    @php
        $parts = explode('.', (string) $permission->name, 2);
        $moduleKey = $parts[0];
        $actionKey = $parts[1] ?? 'index';
    @endphp
    <div class="row">
        <div class="col-12 col-md-8 col-lg-6">
            <x-adminlte-card title="Permission: {{ $permission->name }}" theme="default" icon="fas fa-sm fa-user-shield" collapsible>
                <x-adminlte-input name="name" label="Permission Name" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $permission->name }}" readonly/>

                <div class="form-group row">
                    <label class="col-md-4 control-label">Module</label>
                    <div class="col-md-8 d-flex align-items-center">
                        <span class="ap-pill ap-pill-neutral">
                            <i class="fas fa-cube fa-xs"></i> {{ $moduleKey }}
                        </span>
                    </div>
                </div>

                <div class="form-group row mb-0">
                    <label class="col-md-4 control-label">Action</label>
                    <div class="col-md-8 d-flex align-items-center">
                        <span class="ap-pill ap-pill-success">
                            <i class="fas fa-bolt fa-xs"></i> {{ $actionKey }}
                        </span>
                    </div>
                </div>

                <x-slot name="footerSlot">
                    <a href="{{ route('permissions') }}">
                        <x-adminlte-button class="btn-flat" label="{{ __('adminlte::adminlte.back') }}" theme="default" icon="fas fa-chevron-left"/>
                    </a>
                    <a href="{{ route('permissions.edit', $permission->id) }}">
                        <x-adminlte-button class="btn-flat" label="Edit Permission" theme="primary" icon="fas fa-pen"/>
                    </a>
                </x-slot>
            </x-adminlte-card>
        </div>
    </div>
@stop
