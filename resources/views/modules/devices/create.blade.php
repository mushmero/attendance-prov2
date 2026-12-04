@extends('lapdash::page')

@section(config('adminlte.title'), 'AdminLTE')

@section('content_header')
    <h1 class="m-0 text-dark">{{ $title }}</h1>
@stop

@section('content')
    @php
        $hasOld = old('_token') !== null;
        $selectedMethods = array_map('strval', (array) ($hasOld ? old('allowed_methods', []) : ['kiosk', 'people_no']));
        $isActiveChecked = $hasOld ? (bool) old('is_active') : true;
        $enableHmacChecked = $hasOld ? (bool) old('enable_hmac') : false;
        $selectedType = (string) old('type', 'kiosk');
    @endphp
    <div class="row">
        <div class="col-12">
            @include('flash::message')
            <form class="form" action="{{ route('devices.store') }}" method="post">
                @csrf
                <x-adminlte-card title="{{ $table_title }}" theme="default" icon="fas fa-sm fa-hdd" collapsible>
                    <div class="row">
                        <div class="col-12 col-md-6">
                            <x-adminlte-input name="name" label="Device Name" placeholder="e.g. Main Lobby Kiosk" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" required enable-old-support/>

                            <x-adminlte-input name="device_uid" label="Device UID" placeholder="e.g. KIOSK-LOBBY-01" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" required enable-old-support>
                                <x-slot name="bottomSlot">
                                    <span class="text-muted small">Automatically normalized to uppercase.</span>
                                </x-slot>
                            </x-adminlte-input>

                            <x-adminlte-select name="type" label="Device Type" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" required>
                                @foreach ($types as $type)
                                    <option value="{{ $type }}" {{ $selectedType === $type ? 'selected' : '' }}>
                                        {{ ucwords(str_replace('_', ' ', $type)) }}
                                    </option>
                                @endforeach
                            </x-adminlte-select>

                            <x-adminlte-input name="location" label="Location" placeholder="e.g. HQ Ground Floor" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" enable-old-support/>

                            <div class="form-group row">
                                <label class="col-md-4 control-label">Allowed Methods <span class="text-danger">*</span></label>
                                <div class="col-md-8">
                                    <div class="d-flex flex-wrap" style="gap: 0.5rem 1rem;">
                                        @foreach ($availableMethods as $method)
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox"
                                                    class="custom-control-input"
                                                    id="allowed_method_{{ $method }}"
                                                    name="allowed_methods[]"
                                                    value="{{ $method }}"
                                                    {{ in_array($method, $selectedMethods, true) ? 'checked' : '' }}>
                                                <label class="custom-control-label" for="allowed_method_{{ $method }}">
                                                    {{ strtoupper(str_replace('_', ' ', $method)) }}
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                    @error('allowed_methods')
                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                    @enderror
                                    @error('allowed_methods.*')
                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-md-4 control-label">HMAC Signing</label>
                                <div class="col-md-8 d-flex align-items-center">
                                    <div class="custom-control custom-switch">
                                        <input type="hidden" name="enable_hmac" value="0">
                                        <input type="checkbox" class="custom-control-input" id="enable_hmac" name="enable_hmac" value="1" {{ $enableHmacChecked ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="enable_hmac">Generate HMAC-SHA256 signing secret</label>
                                    </div>
                                    @error('enable_hmac')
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
                                        <label class="custom-control-label" for="is_active">Allow terminal API requests</label>
                                    </div>
                                    @error('is_active')
                                        <div class="text-danger small ml-2">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <div class="form-group row">
                                <label for="ip_whitelist" class="col-md-4 control-label">IP Whitelist</label>
                                <div class="col-md-8">
                                    <textarea id="ip_whitelist" name="ip_whitelist" rows="3" class="form-control tabular-nums @error('ip_whitelist') is-invalid @enderror" placeholder="192.168.1.10&#10;10.0.0.0/24">{{ old('ip_whitelist') }}</textarea>
                                    <small class="form-text text-muted">Optional. Comma or newline separated IPv4/IPv6 addresses or CIDRs.</small>
                                    @error('ip_whitelist')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <x-adminlte-input name="latitude" type="number" step="any" label="Latitude (Optional)" class="tabular-nums" placeholder="e.g. 3.139003" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" enable-old-support/>
                            <x-adminlte-input name="longitude" type="number" step="any" label="Longitude (Optional)" class="tabular-nums" placeholder="e.g. 101.686855" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" enable-old-support/>
                            <x-adminlte-input name="geofence_radius_meters" type="number" min="1" max="50000" label="Geofence Radius (m)" class="tabular-nums" placeholder="e.g. 150" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" enable-old-support/>
                        </div>
                    </div>
                    <x-slot name="footerSlot">
                        <a href="{{ route('devices') }}">
                            <x-adminlte-button class="btn-flat" label="{{ __('adminlte::adminlte.back') }}" theme="default" icon="fas fa-chevron-left"/>
                        </a>
                        <x-adminlte-button class="btn-flat" type="submit" label="{{ __('adminlte::adminlte.save') }}" theme="primary" icon="fas fa-save"/>
                    </x-slot>
                </x-adminlte-card>
            </form>
        </div>
    </div>
@stop
