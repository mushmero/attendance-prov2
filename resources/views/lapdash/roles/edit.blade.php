@extends('lapdash::page')

@section(config('adminlte.title'), 'AdminLTE')

@section('content_header')
    <h1 class="m-0 text-dark">Roles Management</h1>
@stop

@section('content')
    @php
        $hasOld = old('_token') !== null;
        $selectedSystemPermissions = $hasOld ? (array) old('systemPermissions', []) : $permittedPermissions;
        $selectedModulePermissions = $hasOld ? (array) old('permissions', []) : $permittedPermissions;
    @endphp
    <div class="row">
        <div class="col-12">
            @include('flash::message')
            <form class="form js-role-form" action="{{ route('roles.update', $role->id) }}" method="post">
                @method('put')
                @csrf

                <x-adminlte-card title="Edit Role: {{ $role->name }}" theme="default" icon="fas fa-sm fa-user-cog" collapsible>
                    <div class="row align-items-end">
                        <div class="col-12 col-md-6 mb-3 mb-md-0">
                            <x-adminlte-input name="name" label="Role Name" placeholder="e.g. HR Manager" fgroup-class="mb-0" value="{{ $role->name }}" required enable-old-support/>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="ap-perm-toolbar justify-content-md-end">
                                <span class="ap-pill ap-pill-neutral tabular-nums js-selected-permissions-count">0 / 0 selected</span>
                                <div class="btn-group btn-group-sm" role="group" aria-label="Global permission selection">
                                    <button type="button" class="btn btn-default js-role-select-all">
                                        <i class="fas fa-check-double mr-1"></i> Select All
                                    </button>
                                    <button type="button" class="btn btn-default js-role-clear-all">
                                        <i class="fas fa-times mr-1"></i> Clear All
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </x-adminlte-card>

                <x-adminlte-card title="System Permissions" theme="default" icon="fas fa-sm fa-shield-alt" collapsible>
                    <div class="row">
                        @foreach ($systemPermissions as $key => $value)
                            <div class="col-12">
                                <div class="ap-role-module-card js-role-module-card">
                                    <div class="ap-role-module-header">
                                        <h3 class="ap-role-module-title">{{ __('adminlte::permission.'.$key) }}</h3>
                                        <div class="d-flex align-items-center" style="gap: 0.5rem;">
                                            <span class="ap-pill ap-pill-neutral tabular-nums js-module-count">0 / {{ count($value) }}</span>
                                            <button type="button" class="btn btn-xs btn-default js-module-toggle-all">Select All</button>
                                        </div>
                                    </div>
                                    <div class="ap-role-module-body">
                                        @foreach ($value as $v)
                                            @php
                                                $sysId = 'sys_' . str_replace('.', '_', $v);
                                                $isChecked = in_array($v, $selectedSystemPermissions, true);
                                            @endphp
                                            <div class="ap-perm-check">
                                                <input type="checkbox" class="ap-perm-input js-role-perm-checkbox" name="systemPermissions[]" id="{{ $sysId }}" value="{{ $v }}" {{ $isChecked ? 'checked' : '' }}>
                                                <label class="ap-perm-pill" for="{{ $sysId }}">
                                                    {{ __('adminlte::permission.'.$v) }}
                                                </label>
                                            </div>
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
                            <div class="col-12 col-md-6 col-xl-4 mb-3">
                                <div class="ap-role-module-card js-role-module-card">
                                    <div class="ap-role-module-header">
                                        <h3 class="ap-role-module-title">{{ __('adminlte::permission.'.$key) }}</h3>
                                        <div class="d-flex align-items-center" style="gap: 0.5rem;">
                                            <span class="ap-pill ap-pill-neutral tabular-nums js-module-count">0 / {{ count($value) }}</span>
                                            <button type="button" class="btn btn-xs btn-default js-module-toggle-all">Select All</button>
                                        </div>
                                    </div>
                                    <div class="ap-role-module-body">
                                        @foreach ($value as $v)
                                            @php
                                                $permVal = $key . '.' . $v;
                                                $permId = 'perm_' . str_replace('.', '_', $key . '_' . $v);
                                                $isChecked = in_array($permVal, $selectedModulePermissions, true)
                                                    || (! $hasOld && $v === $key && in_array($v, $selectedModulePermissions, true));
                                                $langKey = 'adminlte::permission.' . str_replace('.', '_', $v);
                                                $permLabel = $v === $key
                                                    ? __('adminlte::permission.index')
                                                    : (\Illuminate\Support\Facades\Lang::has($langKey) ? __($langKey) : ucwords(str_replace(['.', '_'], ' ', $v)));
                                            @endphp
                                            <div class="ap-perm-check">
                                                <input type="checkbox" class="ap-perm-input js-role-perm-checkbox" name="permissions[]" id="{{ $permId }}" value="{{ $permVal }}" {{ $isChecked ? 'checked' : '' }}>
                                                <label class="ap-perm-pill" for="{{ $permId }}">
                                                    {{ $permLabel }}
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <x-slot name="footerSlot">
                        <a href="{{ route('roles') }}">
                            <x-adminlte-button class="btn-flat" label="{{ __('adminlte::adminlte.back') }}" theme="default" icon="fas fa-chevron-left"/>
                        </a>
                        <x-adminlte-button class="btn-flat" type="submit" label="Update Role" theme="success" icon="fas fa-lg fa-save"/>
                    </x-slot>
                </x-adminlte-card>
            </form>
        </div>
    </div>
@stop
