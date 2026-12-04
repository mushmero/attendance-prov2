@extends('lapdash::page')

@section(config('adminlte.title'), 'AdminLTE')

@section('content_header')
    <h1 class="m-0 text-dark">{{ $title }}</h1>
@stop

@section('content')
    <div class="row">
        <div class="col-12">
            @include('flash::message')
            <form class="form" action="{{ route('regularizations.store') }}" method="post" enctype="multipart/form-data">
                @csrf
                <x-adminlte-card title="{{ $table_title }}" theme="default" icon="fas fa-sm fa-user-edit" collapsible>
                    <div class="row">
                        <div class="col-12 col-md-6">
                            <div class="form-group row">
                                <label for="people_id" class="col-md-4 control-label">Staff <span class="text-danger">*</span></label>
                                <div class="col-md-8">
                                    <select id="people_id" name="people_id" class="form-control @error('people_id') is-invalid @enderror" required>
                                        <option value="">-- Select Staff --</option>
                                        @foreach ($people as $person)
                                            <option value="{{ $person->id }}" {{ (string) old('people_id') === (string) $person->id ? 'selected' : '' }}>
                                                {{ $person->fullname }} ({{ $person->people_no }})
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('people_id')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="form-group row">
                                <label for="attendance_id" class="col-md-4 control-label">Existing Attendance</label>
                                <div class="col-md-8">
                                    <select id="attendance_id" name="attendance_id" class="form-control @error('attendance_id') is-invalid @enderror">
                                        <option value="">-- None / Create New Record --</option>
                                        @foreach ($attendances as $att)
                                            <option value="{{ $att->id }}" {{ (string) old('attendance_id') === (string) $att->id ? 'selected' : '' }}>
                                                #{{ $att->id }} — {{ $att->people_no }} ({{ $att->status ?? 'Recorded' }} @ {{ $att->clock_in ?? $att->scheduled_in ?? $att->created_at?->toDateString() }})
                                            </option>
                                        @endforeach
                                    </select>
                                    <small class="form-text text-muted">Optional: link an existing attendance record to update.</small>
                                    @error('attendance_id')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <x-adminlte-input name="target_date" type="date" label="Target Date" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ old('target_date') }}" required enable-old-support/>
                            <x-adminlte-input name="requested_clock_in" type="datetime-local" label="Requested Clock In" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ old('requested_clock_in') }}" enable-old-support/>
                        </div>

                        <div class="col-12 col-md-6">
                            <x-adminlte-input name="requested_clock_out" type="datetime-local" label="Requested Clock Out" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ old('requested_clock_out') }}" enable-old-support/>

                            <div class="form-group row">
                                <label for="reason" class="col-md-4 control-label">Reason <span class="text-danger">*</span></label>
                                <div class="col-md-8">
                                    <textarea id="reason" name="reason" rows="3" class="form-control @error('reason') is-invalid @enderror" placeholder="Explain missed punch or correction..." required>{{ old('reason') }}</textarea>
                                    @error('reason')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="form-group row">
                                <label for="attachment" class="col-md-4 control-label">Attachment</label>
                                <div class="col-md-8">
                                    <input id="attachment" type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png" class="form-control-file @error('attachment') is-invalid @enderror">
                                    <small class="form-text text-muted">PDF, JPG, or PNG up to 5 MB.</small>
                                    @error('attachment')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                    <x-slot name="footerSlot">
                        <a href="{{ route('regularizations') }}">
                            <x-adminlte-button class="btn-flat" label="{{ __('adminlte::adminlte.back') }}" theme="default" icon="fas fa-chevron-left"/>
                        </a>
                        <x-adminlte-button class="btn-flat" type="submit" label="Submit" theme="success" icon="fas fa-lg fa-save"/>
                    </x-slot>
                </x-adminlte-card>
            </form>
        </div>
    </div>
@stop
