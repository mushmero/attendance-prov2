@extends('lapdash::page')

@section(config('adminlte.title'), 'AdminLTE')

@section('content_header')
    <h1 class="m-0 text-dark">{{ $title }}</h1>
@stop

@section('content')
    @php
        $hasOld = old('_token') !== null;
        $isPaidChecked = $hasOld ? (bool) old('is_paid') : (bool) $data->is_paid;
        $requiresAttachmentChecked = $hasOld ? (bool) old('requires_attachment') : (bool) $data->requires_attachment;
        $isActiveChecked = $hasOld ? (bool) old('is_active') : (bool) $data->is_active;
    @endphp
    <div class="row">
        <div class="col-12">
            @include('flash::message')
            <form class="form" action="{{ route('leave_types.update', $data->id) }}" method="post">
                @method('put')
                @csrf
                <x-adminlte-card title="{{ $table_title }} {{ $data->name }}" theme="default" icon="fas fa-sm fa-calendar-check" collapsible>
                    <div class="row">
                        <div class="col-12 col-md-6">
                            <x-adminlte-input name="code" label="Leave Code" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->code }}" required enable-old-support/>
                            <x-adminlte-input name="name" label="Leave Name" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->name }}" required enable-old-support/>
                            <x-adminlte-input name="default_days_per_year" type="number" step="0.5" min="0" max="366" label="Days / Year" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->default_days_per_year }}" required enable-old-support/>
                        </div>

                        <div class="col-12 col-md-6">
                            <div class="form-group row">
                                <label class="col-md-4 control-label">Paid Leave</label>
                                <div class="col-md-8 d-flex align-items-center">
                                    <div class="custom-control custom-switch">
                                        <input type="hidden" name="is_paid" value="0">
                                        <input type="checkbox" class="custom-control-input" id="is_paid" name="is_paid" value="1" {{ $isPaidChecked ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="is_paid">Counts as paid leave</label>
                                    </div>
                                    @error('is_paid')
                                        <div class="text-danger small ml-2">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-md-4 control-label">Attachment</label>
                                <div class="col-md-8 d-flex align-items-center">
                                    <div class="custom-control custom-switch">
                                        <input type="hidden" name="requires_attachment" value="0">
                                        <input type="checkbox" class="custom-control-input" id="requires_attachment" name="requires_attachment" value="1" {{ $requiresAttachmentChecked ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="requires_attachment">Require supporting document</label>
                                    </div>
                                    @error('requires_attachment')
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
                                        <label class="custom-control-label" for="is_active">Available for leave requests</label>
                                    </div>
                                    @error('is_active')
                                        <div class="text-danger small ml-2">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                    <x-slot name="footerSlot">
                        <a href="{{ route('leave_types') }}">
                            <x-adminlte-button class="btn-flat" label="{{ __('adminlte::adminlte.back') }}" theme="default" icon="fas fa-chevron-left"/>
                        </a>
                        <x-adminlte-button class="btn-flat" type="submit" label="Submit" theme="success" icon="fas fa-lg fa-save"/>
                    </x-slot>
                </x-adminlte-card>
            </form>
        </div>
    </div>
@stop
