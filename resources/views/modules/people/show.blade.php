@extends('lapdash::page')

@section(config('adminlte.title'), 'AdminLTE')

@section('content_header')
    <h1 class="m-0 text-dark">{{ $title }}</h1>
@stop

@section('content')
    <div class="row">
        <div class="col-12">
            <x-adminlte-card title="{{ $table_title }} " theme="default" icon="fas fa-sm fa-user-alt" collapsible>
                <div class="row">
                    <div class="col-12 col-md-6">
                        <div class="row">
                            <label for="people_no" class="col-md-2">People No</label>
                            <div class="col-md-10">
                                <span class="text-bold h4">{{ $data->people_no }}</span>
                            </div> 
                        </div>
                    </div>
                    <div class="col-12 col-md-6">&nbsp;</div>
                    <div class="col-12 col-md-6">                    
                        <x-adminlte-input name="fullname" label="Full Name" fgroup-class="row" label-class="col-md-2 control-label" igroup-class="col-md-10" value="{{ $data->fullname }}" readonly/>
                        <x-adminlte-input name="address" label="Address" fgroup-class="row" label-class="col-md-2 control-label" igroup-class="col-md-10" value="{{ $data->address }}" readonly/>
                        <x-adminlte-input name="postal_code" label="Postal Code" fgroup-class="row" label-class="col-md-2 control-label" igroup-class="col-md-10" value="{{ $data->postal_code }}" readonly/>
                        <x-adminlte-input name="country" label="Country" fgroup-class="row" label-class="col-md-2 control-label" igroup-class="col-md-10" value="{{ $data->country ? \App\Helpers\Helper::getCountryByCca2($data->country)->name : '' }}" readonly/>
                        <x-adminlte-input name="department" label="Department" fgroup-class="row" label-class="col-md-2 control-label" igroup-class="col-md-10" value="{{ $data->department ? $data->department->name : '' }}" readonly/>
                    </div>
                    <div class="col-12 col-md-6">
                        <x-adminlte-input name="gender" label="Gender" fgroup-class="row" label-class="col-md-2 control-label" igroup-class="col-md-10" value="{{ $data->gender }}" readonly/>
                        <x-adminlte-input name="city" label="City" fgroup-class="row" label-class="col-md-2 control-label" igroup-class="col-md-10" value="{{ $data->city }}" readonly/>
                        <x-adminlte-input name="state" label="State" fgroup-class="row" label-class="col-md-2 control-label" igroup-class="col-md-10" value="{{ $data->state }}" readonly/>
                        <x-adminlte-input name="level" label="Level" fgroup-class="row" label-class="col-md-2 control-label" igroup-class="col-md-10" value="{{ $data->level ? $data->level->name : '' }}" readonly/>
                        <x-adminlte-input name="unit" label="Unit" fgroup-class="row" label-class="col-md-2 control-label" igroup-class="col-md-10" value="{{ $data->unit ? $data->unit->name : '' }}" readonly/>
                    </div>
                </div>

                @php
                    $empStatus = $data->employment_status ?? 'active';
                    $empStatusClass = match ($empStatus) {
                        'active' => 'ap-pill-success',
                        'probation' => 'ap-pill-warning',
                        'suspended', 'resigned' => 'ap-pill-danger',
                        default => 'ap-pill-neutral',
                    };
                @endphp
                <hr class="my-3">
                <h6 class="text-muted text-uppercase font-weight-bold small mb-3">Organization &amp; Employment</h6>
                <div class="row">
                    <div class="col-12 col-md-6">
                        <x-adminlte-input name="branch" label="Branch" fgroup-class="row" label-class="col-md-2 control-label" igroup-class="col-md-10" value="{{ $data->branch ? $data->branch->name . ' (' . $data->branch->code . ')' : '-' }}" readonly/>
                        <x-adminlte-input name="supervisor" label="Supervisor" fgroup-class="row" label-class="col-md-2 control-label" igroup-class="col-md-10" value="{{ $data->supervisor ? $data->supervisor->fullname . ' (' . $data->supervisor->people_no . ')' : '-' }}" readonly/>
                        <x-adminlte-input name="account_user" label="Login Account" fgroup-class="row" label-class="col-md-2 control-label" igroup-class="col-md-10" value="{{ $data->accountUser ? $data->accountUser->name . ' (' . $data->accountUser->email . ')' : '-' }}" readonly/>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="form-group row">
                            <label class="col-md-2 control-label">Status</label>
                            <div class="col-md-10 d-flex align-items-center">
                                <span class="ap-pill {{ $empStatusClass }}">{{ ucfirst($empStatus) }}</span>
                            </div>
                        </div>
                        <x-adminlte-input name="joined_at" label="Joined Date" class="tabular-nums" fgroup-class="row" label-class="col-md-2 control-label" igroup-class="col-md-10" value="{{ $data->joined_at ? $data->joined_at->format('Y-m-d') : '-' }}" readonly/>
                    </div>
                </div>
                <div class="row">
                    <div class="col-12">                        
                        <x-adminlte-card title="{{ $table_kpi_title }} for {{ $data->people_no }}" theme="default" header-class="bg-gray" icon="fas fa-sm fa-chart-line" collapsible="collapsed">
                            <div class="row">
                                <div class="col-12 col-md-3">
                                    <x-adminlte-info-box title="Normal (Total)" class="text-bold" text="{{ $performance['total_normal'] }}" icon="fas fa-lg fa-calendar-alt" icon-theme="gradient-success"/>
                                </div>
                                <div class="col-12 col-md-3">
                                    <x-adminlte-info-box title="Late (Total)" class="text-bold" text="{{ $performance['total_late'] }}" icon="fas fa-lg fa-calendar-alt" icon-theme="gradient-danger"/>
                                </div>
                                <div class="col-12 col-md-3">
                                    <x-adminlte-info-box title="Normal (Monthly)" class="text-bold" text="{{ $performance['month_normal'] }}" icon="fas fa-lg fa-calendar-alt" icon-theme="gradient-green"/>
                                </div>
                                <div class="col-12 col-md-3">
                                    <x-adminlte-info-box title="Late (Monthly)" class="text-bold" text="{{ $performance['month_late'] }}" icon="fas fa-lg fa-calendar-alt" icon-theme="gradient-red"/>
                                </div>
                            </div>
                        </x-adminlte-card>
                    </div>
                </div>
                <div class="row">
                    <div class="col-12">
                        <x-adminlte-card title="Bound Hardware / NFC Credentials" theme="default" icon="fas fa-sm fa-id-badge" collapsible>
                            @if (\App\Helpers\Helper::urlHasPermission('people_credentials'))
                                <x-slot name="toolsSlot">
                                    <a href="{{ route('people_credentials.create', ['people_id' => $data->id]) }}">
                                        <x-adminlte-button class="btn-sm btn-flat" label="Bind Credential" theme="success" icon="fas fa-plus"/>
                                    </a>
                                </x-slot>
                            @endif

                            @if (($credentials ?? collect())->isEmpty())
                                <p class="text-muted small mb-0">No hardware, NFC, or biometric credentials bound to this staff member yet.</p>
                            @else
                                <div class="table-responsive">
                                    <table class="table table-hover table-sm mb-0">
                                        <thead>
                                            <tr>
                                                <th>Type</th>
                                                <th>Credential UID</th>
                                                <th>Label</th>
                                                <th>Status</th>
                                                <th>Revoked At</th>
                                                <th class="text-right">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($credentials as $credential)
                                                @php
                                                    $isCredActive = $credential->is_active && $credential->revoked_at === null;
                                                @endphp
                                                <tr>
                                                    <td>
                                                        <span class="ap-pill ap-pill-neutral">
                                                            {{ strtoupper(str_replace('_', ' ', $credential->credential_type)) }}
                                                        </span>
                                                    </td>
                                                    <td class="tabular-nums">{{ $credential->credential_uid }}</td>
                                                    <td>{{ $credential->label ?? '-' }}</td>
                                                    <td>
                                                        @if ($isCredActive)
                                                            <span class="ap-pill ap-pill-success">Active</span>
                                                        @else
                                                            <span class="ap-pill ap-pill-danger">Revoked</span>
                                                        @endif
                                                    </td>
                                                    <td class="tabular-nums">{{ $credential->revoked_at?->format('Y-m-d H:i') ?? '-' }}</td>
                                                    <td class="text-right">
                                                        @if (\App\Helpers\Helper::urlHasPermission('people_credentials'))
                                                            <a href="{{ route('people_credentials.show', $credential->id) }}" class="btn btn-xs btn-default text-teal" title="View Credential">
                                                                <i class="fa fa-lg fa-fw fa-eye"></i>
                                                            </a>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </x-adminlte-card>
                    </div>
                </div>
                @php
                    $canExportPii = \App\Helpers\Helper::urlHasPermission('people.export_pii') || (auth()->user()?->can('people.export_pii') ?? false);
                    $canAnonymize = \App\Helpers\Helper::urlHasPermission('people.anonymize') || (auth()->user()?->can('people.anonymize') ?? false);
                @endphp
                @if ($canExportPii || $canAnonymize)
                    <div class="row">
                        <div class="col-12">
                            <x-adminlte-card title="PDPA / GDPR Data Compliance" theme="default" icon="fas fa-sm fa-shield-alt" collapsible>
                                <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 1rem;">
                                    <div>
                                        <span class="font-weight-bold d-block">Data Subject Rights &amp; Erasure</span>
                                        <span class="text-muted small">
                                            Export a structured JSON copy of personal data or permanently anonymize PII while preserving attendance and payroll aggregates.
                                        </span>
                                    </div>
                                    <div class="d-flex flex-wrap align-items-center" style="gap: 0.5rem;">
                                        @if ($canExportPii)
                                            <a href="{{ route('people.export_pii', $data->id) }}" class="btn btn-sm btn-outline-primary btn-flat">
                                                <i class="fas fa-file-download mr-1" aria-hidden="true"></i> Export Personal Data (JSON)
                                            </a>
                                        @endif
                                        @if ($canAnonymize)
                                            <form action="{{ route('people.anonymize', $data->id) }}" method="post" class="js-confirm-action d-inline" data-confirm="Anonymize this staff member? All personal identifiable information (PII) will be permanently cleared and active hardware/NFC credentials will be revoked." data-confirm-title="Anonymize Staff" data-confirm-button="Yes, anonymize">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-danger btn-flat">
                                                    <i class="fas fa-user-secret mr-1" aria-hidden="true"></i> Anonymize Staff
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </x-adminlte-card>
                        </div>
                    </div>
                @endif
                <x-slot name="footerSlot">
                    <a href="{{ route('people') }}">
                        <x-adminlte-button class="btn-flat" label="{{ __('adminlte::adminlte.back') }}" theme="default" icon="fas fa-chevron-left"/>
                    </a>
                </x-slot>
            </x-adminlte-card>
        </div>
    </div>
@stop