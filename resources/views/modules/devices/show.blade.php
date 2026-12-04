@extends('lapdash::page')

@section(config('adminlte.title'), 'AdminLTE')

@section('content_header')
    <h1 class="m-0 text-dark">{{ $title }}</h1>
@stop

@section('content')
    @php
        $flashToken = session('flash_device_token');
        $flashHmac = session('flash_device_hmac_secret');
        $allowedMethods = (array) ($data->allowed_methods ?? []);
        $ipWhitelist = (array) ($data->ip_whitelist ?? []);
        $hasHmac = is_string($data->hmac_secret) && $data->hmac_secret !== '';
    @endphp
    <div class="row">
        <div class="col-12">
            @include('flash::message')

            @if ($flashToken || $flashHmac)
                <x-adminlte-card title="Credentials Generated — Copy Now" theme="warning" icon="fas fa-sm fa-key">
                    <p class="mb-3 text-muted small">
                        These credentials are displayed <strong>only once</strong> and cannot be retrieved again. Store them securely in your hardware terminal configuration.
                    </p>
                    <div class="row">
                        @if ($flashToken)
                            <div class="col-12 col-md-6 mb-3 mb-md-0">
                                <label for="device-api-token" class="control-label">Bearer API Token</label>
                                <div class="input-group">
                                    <input id="device-api-token" type="text" class="form-control tabular-nums text-monospace" value="{{ $flashToken }}" readonly>
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-primary btn-flat js-copy-text" data-copy-target="#device-api-token">
                                            Copy Token
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if ($flashHmac)
                            <div class="col-12 col-md-6">
                                <label for="device-hmac-secret" class="control-label">HMAC-SHA256 Secret</label>
                                <div class="input-group">
                                    <input id="device-hmac-secret" type="text" class="form-control tabular-nums text-monospace" value="{{ $flashHmac }}" readonly>
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-primary btn-flat js-copy-text" data-copy-target="#device-hmac-secret">
                                            Copy Secret
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </x-adminlte-card>
            @endif

            <x-adminlte-card title="{{ $table_title }}" theme="default" icon="fas fa-sm fa-hdd" collapsible>
                <div class="row">
                    <div class="col-12 col-md-6">
                        <x-adminlte-input name="device_uid" label="Device UID" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->device_uid }}" readonly/>
                        <x-adminlte-input name="name" label="Device Name" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->name }}" readonly/>
                        <x-adminlte-input name="type" label="Device Type" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ ucwords(str_replace('_', ' ', $data->type)) }}" readonly/>
                        <x-adminlte-input name="location" label="Location" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->location ?? '-' }}" readonly/>

                        <div class="form-group row">
                            <label class="col-md-4 control-label">Status</label>
                            <div class="col-md-8 d-flex flex-wrap align-items-center" style="gap: 0.5rem;">
                                @if ($data->isOnline())
                                    <span class="ap-pill ap-pill-success">Online</span>
                                @else
                                    <span class="ap-pill ap-pill-neutral">Offline</span>
                                @endif

                                @if ($data->is_active)
                                    <span class="ap-pill ap-pill-success">Active</span>
                                @else
                                    <span class="ap-pill ap-pill-danger">Inactive</span>
                                @endif

                                @if ($hasHmac)
                                    <span class="ap-pill ap-pill-success">HMAC Enabled</span>
                                @else
                                    <span class="ap-pill ap-pill-neutral">HMAC Off</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <x-adminlte-input name="last_heartbeat_at" label="Last Heartbeat" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->last_heartbeat_at?->format('Y-m-d H:i:s') ?? 'Never' }}" readonly/>

                        <div class="form-group row">
                            <label class="col-md-4 control-label">Allowed Methods</label>
                            <div class="col-md-8 d-flex flex-wrap align-items-center" style="gap: 0.4rem;">
                                @forelse ($allowedMethods as $method)
                                    <span class="ap-pill ap-pill-neutral">{{ strtoupper(str_replace('_', ' ', $method)) }}</span>
                                @empty
                                    <span class="text-muted small">None</span>
                                @endforelse
                            </div>
                        </div>

                        <div class="form-group row">
                            <label class="col-md-4 control-label">IP Whitelist</label>
                            <div class="col-md-8 d-flex flex-wrap align-items-center" style="gap: 0.4rem;">
                                @forelse ($ipWhitelist as $ip)
                                    <span class="ap-pill ap-pill-neutral tabular-nums">{{ $ip }}</span>
                                @empty
                                    <span class="text-muted small">Any IP (unrestricted)</span>
                                @endforelse
                            </div>
                        </div>

                        <div class="form-group row">
                            <label class="col-md-4 control-label">Geofence</label>
                            <div class="col-md-8 d-flex align-items-center">
                                @if ($data->hasGeofence())
                                    <span class="tabular-nums">
                                        {{ number_format((float) $data->latitude, 6) }}, {{ number_format((float) $data->longitude, 6) }}
                                        ({{ $data->geofence_radius_meters }} m)
                                    </span>
                                @else
                                    <span class="text-muted small">Not configured</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <hr class="my-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 0.75rem;">
                    <div>
                        <span class="font-weight-bold d-block">API Token Security</span>
                        <span class="text-muted small">Rotating the token immediately invalidates the previous bearer token (and regenerates HMAC secret if enabled).</span>
                    </div>
                    <form action="{{ route('devices.rotate_token', $data->id) }}" method="post" class="js-confirm-action" data-confirm="Rotate API token for this device? The previous token will stop working immediately." data-confirm-title="Rotate Device Token" data-confirm-button="Yes, rotate token">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-warning btn-flat">
                            <i class="fas fa-sync-alt mr-1" aria-hidden="true"></i> Rotate Token
                        </button>
                    </form>
                </div>

                <x-slot name="footerSlot">
                    <a href="{{ route('devices') }}">
                        <x-adminlte-button class="btn-flat" label="{{ __('adminlte::adminlte.back') }}" theme="default" icon="fas fa-chevron-left"/>
                    </a>
                    <a href="{{ route('devices.edit', $data->id) }}">
                        <x-adminlte-button class="btn-flat" label="Edit" theme="primary" icon="fas fa-edit"/>
                    </a>
                </x-slot>
            </x-adminlte-card>
        </div>
    </div>
@stop
