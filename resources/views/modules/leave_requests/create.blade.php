@extends('lapdash::page')

@section(config('adminlte.title'), 'AdminLTE')

@section('content_header')
    <h1 class="m-0 text-dark">{{ $title }}</h1>
@stop

@section('content')
    <div class="row">
        <div class="col-12">
            @include('flash::message')
            <form class="form" action="{{ route('leave_requests.store') }}" method="post" enctype="multipart/form-data">
                @csrf
                <x-adminlte-card title="{{ $table_title }}" theme="default" icon="fas fa-sm fa-calendar-minus" collapsible>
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
                                <label for="leave_type_id" class="col-md-4 control-label">Leave Type <span class="text-danger">*</span></label>
                                <div class="col-md-8">
                                    <select id="leave_type_id" name="leave_type_id" class="form-control @error('leave_type_id') is-invalid @enderror" required>
                                        <option value="">-- Select Leave Type --</option>
                                        @foreach ($leaveTypes as $leaveType)
                                            <option value="{{ $leaveType->id }}" {{ (string) old('leave_type_id') === (string) $leaveType->id ? 'selected' : '' }}>
                                                {{ $leaveType->name }} ({{ $leaveType->code }}){{ $leaveType->requires_attachment ? ' — Attachment Required' : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('leave_type_id')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <x-adminlte-input name="start_date" type="date" label="Start Date" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ old('start_date') }}" required enable-old-support/>
                            <x-adminlte-input name="end_date" type="date" label="End Date" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ old('end_date') }}" required enable-old-support/>
                        </div>

                        <div class="col-12 col-md-6">
                            <div class="form-group row">
                                <label for="half_day" class="col-md-4 control-label">Half Day</label>
                                <div class="col-md-8">
                                    @php $selectedHalfDay = old('half_day', 'none'); @endphp
                                    <select id="half_day" name="half_day" class="form-control @error('half_day') is-invalid @enderror">
                                        <option value="none" {{ $selectedHalfDay === 'none' ? 'selected' : '' }}>Full Day (None)</option>
                                        <option value="am" {{ $selectedHalfDay === 'am' ? 'selected' : '' }}>Morning (AM)</option>
                                        <option value="pm" {{ $selectedHalfDay === 'pm' ? 'selected' : '' }}>Afternoon (PM)</option>
                                    </select>
                                    <small class="form-text text-muted">Half-day option applies to single-day requests only.</small>
                                    @error('half_day')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="form-group row">
                                <label for="reason" class="col-md-4 control-label">Reason <span class="text-danger">*</span></label>
                                <div class="col-md-8">
                                    <textarea id="reason" name="reason" rows="3" class="form-control @error('reason') is-invalid @enderror" placeholder="Enter reason for leave..." required>{{ old('reason') }}</textarea>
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
                        <a href="{{ route('leave_requests') }}">
                            <x-adminlte-button class="btn-flat" label="{{ __('adminlte::adminlte.back') }}" theme="default" icon="fas fa-chevron-left"/>
                        </a>
                        <x-adminlte-button class="btn-flat" type="submit" label="Submit" theme="success" icon="fas fa-lg fa-save"/>
                    </x-slot>
                </x-adminlte-card>
            </form>
        </div>
    </div>
@stop
