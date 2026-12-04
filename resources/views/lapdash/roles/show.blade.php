@extends('lapdash::page')

@section(config('adminlte.title'), 'AdminLTE')

@section('content_header')
    <h1 class="m-0 text-dark">Roles Management</h1>
@stop

@section('content')
    <div class="row">
        <div class="col-12">
            <x-adminlte-card title="Role Overview: {{ $role->name }}" theme="default" icon="fas fa-sm fa-user-alt" collapsible>
                <div class="row align-items-center">
                    <div class="col-12 col-md-6 mb-3 mb-md-0">
                        <x-adminlte-input name="name" label="Role Name" fgroup-class="mb-0" value="{{ $role->name }}" readonly/>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="ap-perm-toolbar justify-content-md-end">
                            <span class="ap-pill {{ count($permittedPermissions) > 0 ? 'ap-pill-success' : 'ap-pill-neutral' }} tabular-nums">
                                <i class="fas fa-key fa-xs"></i> {{ count($permittedPermissions) }} granted
                            </span>
                        </div>
                    </div>
                </div>
                <x-slot name="footerSlot">
                    <a href="{{ route('roles') }}">
                        <x-adminlte-button class="btn-flat" label="{{ __('adminlte::adminlte.back') }}" theme="default" icon="fas fa-chevron-left"/>
                    </a>
                    <a href="{{ route('roles.edit', $role->id) }}">
                        <x-adminlte-button class="btn-flat" label="Edit Role" theme="primary" icon="fas fa-pen"/>
                    </a>
                </x-slot>
            </x-adminlte-card>

            <x-adminlte-card title="System Permissions" theme="default" icon="fas fa-sm fa-shield-alt" collapsible>
                <div class="row">
                    @foreach ($systemPermissions as $key => $value)
                        @php
                            $sysGrantedCount = collect($value)->filter(fn ($v) => in_array($v, $permittedPermissions, true))->count();
                        @endphp
                        <div class="col-12">
                            <div class="ap-role-module-card">
                                <div class="ap-role-module-header">
                                    <h3 class="ap-role-module-title">{{ __('adminlte::permission.'.$key) }}</h3>
                                    <span class="ap-pill {{ $sysGrantedCount > 0 ? 'ap-pill-success' : 'ap-pill-neutral' }} tabular-nums">
                                        {{ $sysGrantedCount }} / {{ count($value) }}
                                    </span>
                                </div>
                                <div class="ap-role-module-body">
                                    @foreach ($value as $v)
                                        @php
                                            $isGranted = in_array($v, $permittedPermissions, true);
                                        @endphp
                                        <span class="ap-pill {{ $isGranted ? 'ap-pill-success' : 'ap-pill-neutral' }}" title="{{ $isGranted ? 'Granted' : 'Not Granted' }}">
                                            <i class="fas {{ $isGranted ? 'fa-check' : 'fa-minus' }} fa-xs"></i>
                                            {{ __('adminlte::permission.'.$v) }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-adminlte-card>

            <x-adminlte-card title="Module Permissions" theme="default" icon="fas fa-sm fa-th-large" collapsible>
                <div class="row">
                    @foreach ($permissions as $key => $value)
                        @php
                            $modGrantedCount = collect($value)->filter(fn ($v) => in_array($key.'.'.$v, $permittedPermissions, true) || ($v === $key && in_array($v, $permittedPermissions, true)))->count();
                        @endphp
                        <div class="col-12 col-md-6 col-xl-4 mb-3">
                            <div class="ap-role-module-card">
                                <div class="ap-role-module-header">
                                    <h3 class="ap-role-module-title">{{ __('adminlte::permission.'.$key) }}</h3>
                                    <span class="ap-pill {{ $modGrantedCount > 0 ? 'ap-pill-success' : 'ap-pill-neutral' }} tabular-nums">
                                        {{ $modGrantedCount }} / {{ count($value) }}
                                    </span>
                                </div>
                                <div class="ap-role-module-body">
                                    @foreach ($value as $v)
                                        @php
                                            $isGranted = in_array($key.'.'.$v, $permittedPermissions, true) || ($v === $key && in_array($v, $permittedPermissions, true));
                                            $langKey = 'adminlte::permission.' . str_replace('.', '_', $v);
                                            $permLabel = $v === $key
                                                ? __('adminlte::permission.index')
                                                : (\Illuminate\Support\Facades\Lang::has($langKey) ? __($langKey) : ucwords(str_replace(['.', '_'], ' ', $v)));
                                        @endphp
                                        <span class="ap-pill {{ $isGranted ? 'ap-pill-success' : 'ap-pill-neutral' }}" title="{{ $isGranted ? 'Granted' : 'Not Granted' }}">
                                            <i class="fas {{ $isGranted ? 'fa-check' : 'fa-minus' }} fa-xs"></i>
                                            {{ $permLabel }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-adminlte-card>
        </div>
    </div>
@stop
