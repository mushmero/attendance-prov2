@extends('lapdash::page')

@section(config('adminlte.title'), 'AdminLTE')

@section('content_header')
    <h1 class="m-0 text-dark">{{ $title }}</h1>
@stop

@section('content')
    @php
        $hasOld = old('_token') !== null;
        $selectedPersonId = (string) old('people_id', request('people_id', ''));
        $selectedType = (string) old('credential_type', 'nfc_card');
        $isActiveChecked = $hasOld ? (bool) old('is_active') : true;
    @endphp
    <div class="row">
        <div class="col-12">
            @include('flash::message')
            <form class="form" action="{{ route('people_credentials.store') }}" method="post">
                @csrf
                <x-adminlte-card title="{{ $table_title }}" theme="default" icon="fas fa-sm fa-id-badge" collapsible>
                    <div class="row">
                        <div class="col-12 col-md-6">
                            <x-adminlte-select name="people_id" label="Staff Member" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" required>
                                <option value="">-- Select Staff --</option>
                                @foreach ($people as $person)
                                    <option value="{{ $person->id }}" {{ $selectedPersonId === (string) $person->id ? 'selected' : '' }}>
                                        {{ $person->people_no }} - {{ $person->fullname }}
                                    </option>
                                @endforeach
                            </x-adminlte-select>

                            <x-adminlte-select name="credential_type" label="Credential Type" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" required>
                                @foreach ($types as $type)
                                    <option value="{{ $type }}" {{ $selectedType === $type ? 'selected' : '' }}>
                                        {{ strtoupper(str_replace('_', ' ', $type)) }}
                                    </option>
                                @endforeach
                            </x-adminlte-select>
                        </div>

                        <div class="col-12 col-md-6">
                            <x-adminlte-input name="credential_uid" label="Credential UID" class="tabular-nums" placeholder="e.g. 04:A2:3F:9B:11:2C" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" required enable-old-support>
                                <x-slot name="bottomSlot">
                                    <span class="text-muted small">External NFC card UID, biometric template ID, or QR token.</span>
                                </x-slot>
                            </x-adminlte-input>

                            <x-adminlte-input name="label" label="Label (Optional)" placeholder="e.g. Primary Office Badge" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" enable-old-support/>

                            <div class="form-group row">
                                <label class="col-md-4 control-label">Active</label>
                                <div class="col-md-8 d-flex align-items-center">
                                    <div class="custom-control custom-switch">
                                        <input type="hidden" name="is_active" value="0">
                                        <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" {{ $isActiveChecked ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="is_active">Credential is active for terminal punches</label>
                                    </div>
                                    @error('is_active')
                                        <div class="text-danger small ml-2">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                    <x-slot name="footerSlot">
                        <a href="{{ route('people_credentials') }}">
                            <x-adminlte-button class="btn-flat" label="{{ __('adminlte::adminlte.back') }}" theme="default" icon="fas fa-chevron-left"/>
                        </a>
                        <x-adminlte-button class="btn-flat" type="submit" label="{{ __('adminlte::adminlte.save') }}" theme="primary" icon="fas fa-save"/>
                    </x-slot>
                </x-adminlte-card>
            </form>
        </div>
    </div>
@stop
