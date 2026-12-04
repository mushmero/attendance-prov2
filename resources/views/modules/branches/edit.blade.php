@extends('lapdash::page')

@section(config('adminlte.title'), 'AdminLTE')

@section('content_header')
    <h1 class="m-0 text-dark">{{ $title }}</h1>
@stop

@section('content')
    @php
        $hasOld = old('_token') !== null;
        $isActiveChecked = $hasOld ? (bool) old('is_active') : (bool) $data->is_active;
        $selectedTimezone = old('timezone', $data->timezone);
    @endphp
    <div class="row">
        <div class="col-12">
            @include('flash::message')
            <form class="form" action="{{ route('branches.update', $data->id) }}" method="post">
                @method('put')
                @csrf
                <x-adminlte-card title="{{ $table_title }} {{ $data->name }}" theme="default" icon="fas fa-sm fa-code-branch" collapsible>
                    <div class="row">
                        <div class="col-12 col-md-6">
                            <x-adminlte-input name="code" label="Branch Code" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ old('code', $data->code) }}" required enable-old-support/>
                            <x-adminlte-input name="name" label="Branch Name" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ old('name', $data->name) }}" required enable-old-support/>
                            <x-adminlte-input name="address" label="Address" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ old('address', $data->address) }}" enable-old-support/>

                            <x-adminlte-select2 id="timezone" name="timezone" label="Timezone" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" igroup-size="md" :config="['placeholder' => 'Select timezone']" required enable-old-support>
                                <option/>
                                @foreach ($timezones as $tz)
                                    <option value="{{ $tz }}" {{ $selectedTimezone === $tz ? 'selected' : '' }}>{{ $tz }}</option>
                                @endforeach
                            </x-adminlte-select2>
                        </div>

                        <div class="col-12 col-md-6">
                            <x-adminlte-input name="latitude" type="number" step="any" label="Latitude" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ old('latitude', $data->latitude) }}" enable-old-support/>
                            <x-adminlte-input name="longitude" type="number" step="any" label="Longitude" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ old('longitude', $data->longitude) }}" enable-old-support/>
                            <x-adminlte-input name="geofence_radius_meters" type="number" min="10" max="50000" label="Geofence Radius (m)" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ old('geofence_radius_meters', $data->geofence_radius_meters ?? 150) }}" enable-old-support/>

                            <div class="form-group row">
                                <label class="col-md-4 control-label" for="is_active">Active</label>
                                <div class="col-md-8 d-flex align-items-center">
                                    <div class="custom-control custom-switch">
                                        <input type="hidden" name="is_active" value="0">
                                        <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" {{ $isActiveChecked ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="is_active">Branch is active for operations</label>
                                    </div>
                                    @error('is_active')
                                        <div class="text-danger small ml-2">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                    <x-slot name="footerSlot">
                        <a href="{{ route('branches') }}">
                            <x-adminlte-button class="btn-flat" label="{{ __('adminlte::adminlte.back') }}" theme="default" icon="fas fa-chevron-left"/>
                        </a>
                        <x-adminlte-button class="btn-flat" type="submit" label="Submit" theme="success" icon="fas fa-lg fa-save"/>
                    </x-slot>
                </x-adminlte-card>
            </form>
        </div>
    </div>
@stop
