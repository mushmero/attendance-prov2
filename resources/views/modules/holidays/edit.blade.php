@extends('lapdash::page')

@section(config('adminlte.title'), 'AdminLTE')

@section('content_header')
    <h1 class="m-0 text-dark">{{ $title }}</h1>
@stop

@section('content')
    @php
        $hasOld = old('_token') !== null;
        $isRecurringChecked = $hasOld ? (bool) old('is_recurring') : (bool) $data->is_recurring;
        $isPaidChecked = $hasOld ? (bool) old('is_paid') : (bool) $data->is_paid;
    @endphp
    <div class="row">
        <div class="col-12">
            @include('flash::message')
            <form class="form" action="{{ route('holidays.update', $data->id) }}" method="post">
                @method('put')
                @csrf
                <x-adminlte-card title="{{ $table_title }} {{ $data->name }}" theme="default" icon="fas fa-sm fa-calendar-day" collapsible>
                    <div class="row">
                        <div class="col-12 col-md-6">
                            <x-adminlte-input name="name" label="Holiday Name" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->name }}" required enable-old-support/>
                            <x-adminlte-input name="holiday_date" type="date" label="Holiday Date" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->holiday_date?->format('Y-m-d') }}" required enable-old-support/>
                            <div class="form-group row">
                                <label class="col-md-4 control-label">Recurring Annually</label>
                                <div class="col-md-8 d-flex align-items-center">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="is_recurring" name="is_recurring" value="1" {{ $isRecurringChecked ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="is_recurring">Repeats every year on same month &amp; day</label>
                                    </div>
                                    @error('is_recurring')
                                        <div class="text-danger small ml-2">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <x-adminlte-input name="country_code" label="Country Code" placeholder="e.g. MY (optional, blank = all)" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" maxlength="10" value="{{ $data->country_code }}" enable-old-support/>
                            <x-adminlte-input name="state" label="State / Region" placeholder="e.g. Selangor (optional, blank = all)" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" maxlength="100" value="{{ $data->state }}" enable-old-support/>
                            <div class="form-group row">
                                <label class="col-md-4 control-label">Paid Holiday</label>
                                <div class="col-md-8 d-flex align-items-center">
                                    <div class="custom-control custom-switch">
                                        <input type="hidden" name="is_paid" value="0">
                                        <input type="checkbox" class="custom-control-input" id="is_paid" name="is_paid" value="1" {{ $isPaidChecked ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="is_paid">Counts as paid holiday</label>
                                    </div>
                                    @error('is_paid')
                                        <div class="text-danger small ml-2">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                    <x-slot name="footerSlot">
                        <a href="{{ route('holidays') }}">
                            <x-adminlte-button class="btn-flat" label="{{ __('adminlte::adminlte.back') }}" theme="default" icon="fas fa-chevron-left"/>
                        </a>
                        <x-adminlte-button class="btn-flat" type="submit" label="Submit" theme="success" icon="fas fa-lg fa-save"/>
                    </x-slot>
                </x-adminlte-card>
            </form>
        </div>
    </div>
@stop
