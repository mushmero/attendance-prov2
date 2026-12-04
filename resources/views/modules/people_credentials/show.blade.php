@extends('lapdash::page')

@section(config('adminlte.title'), 'AdminLTE')

@section('content_header')
    <h1 class="m-0 text-dark">{{ $title }}</h1>
@stop

@section('content')
    @php
        $isActive = $data->is_active && $data->revoked_at === null;
        $staffLabel = $data->person !== null
            ? $data->person->people_no.' - '.$data->person->fullname
            : '-';
    @endphp
    <div class="row">
        <div class="col-12">
            @include('flash::message')
            <x-adminlte-card title="{{ $table_title }}" theme="default" icon="fas fa-sm fa-id-badge" collapsible>
                <div class="row">
                    <div class="col-12 col-md-6">
                        <x-adminlte-input name="staff" label="Staff Member" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $staffLabel }}" readonly/>

                        <div class="form-group row">
                            <label class="col-md-4 control-label">Credential Type</label>
                            <div class="col-md-8 d-flex align-items-center">
                                <span class="ap-pill ap-pill-neutral">
                                    {{ strtoupper(str_replace('_', ' ', $data->credential_type)) }}
                                </span>
                            </div>
                        </div>

                        <x-adminlte-input name="credential_uid" label="Credential UID" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->credential_uid }}" readonly/>
                    </div>

                    <div class="col-12 col-md-6">
                        <x-adminlte-input name="label" label="Label" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->label ?? '-' }}" readonly/>

                        <div class="form-group row">
                            <label class="col-md-4 control-label">Status</label>
                            <div class="col-md-8 d-flex align-items-center">
                                @if ($isActive)
                                    <span class="ap-pill ap-pill-success">Active</span>
                                @else
                                    <span class="ap-pill ap-pill-danger">Revoked</span>
                                @endif
                            </div>
                        </div>

                        <x-adminlte-input name="revoked_at" label="Revoked At" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->revoked_at?->format('Y-m-d H:i:s') ?? '-' }}" readonly/>
                    </div>
                </div>

                @if ($isActive)
                    <hr class="my-3">
                    <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 0.75rem;">
                        <div>
                            <span class="font-weight-bold d-block">Revoke Credential</span>
                            <span class="text-muted small">Revoking immediately blocks this credential from clocking in or out on any hardware terminal.</span>
                        </div>
                        <form action="{{ route('people_credentials.revoke', $data->id) }}" method="post" class="js-confirm-action" data-confirm="Revoke this credential? It will no longer be accepted by hardware terminals." data-confirm-title="Revoke Credential" data-confirm-button="Yes, revoke">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-danger btn-flat">
                                <i class="fas fa-ban mr-1" aria-hidden="true"></i> Revoke Credential
                            </button>
                        </form>
                    </div>
                @endif

                <x-slot name="footerSlot">
                    <a href="{{ route('people_credentials') }}">
                        <x-adminlte-button class="btn-flat" label="{{ __('adminlte::adminlte.back') }}" theme="default" icon="fas fa-chevron-left"/>
                    </a>
                    @if ($data->person !== null)
                        <a href="{{ route('people.show', $data->person->id) }}">
                            <x-adminlte-button class="btn-flat" label="View Staff Profile" theme="primary" icon="fas fa-user"/>
                        </a>
                    @endif
                </x-slot>
            </x-adminlte-card>
        </div>
    </div>
@stop
