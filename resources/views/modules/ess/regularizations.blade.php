@extends('lapdash::page')

@section(config('adminlte.title'), 'AdminLTE')

@section('content_header')
    <h1 class="m-0 text-dark">{{ $title }}</h1>
@stop

@section('content')
    <div class="row">
        <div class="col-12">
            @include('flash::message')

            @if ($person === null)
                <div class="alert alert-info mb-0">
                    <i class="fas fa-info-circle mr-2"></i>
                    No staff profile is linked to your login account yet. Please contact your HR administrator to link your account.
                </div>
            @else
                <form action="{{ route('ess.regularizations.store') }}" method="post" enctype="multipart/form-data">
                    @csrf
                    <x-adminlte-card title="Request Attendance Correction" theme="default" icon="fas fa-sm fa-user-edit" collapsible>
                        <div class="row">
                            <div class="col-12 col-md-6">
                                <div class="form-group row">
                                    <label for="attendance_id" class="col-md-4 control-label">Existing Attendance</label>
                                    <div class="col-md-8">
                                        <select id="attendance_id" name="attendance_id" class="form-control @error('attendance_id') is-invalid @enderror">
                                            <option value="">-- None / Missing Punch --</option>
                                            @foreach ($attendances as $att)
                                                <option value="{{ $att->id }}" {{ (string) old('attendance_id') === (string) $att->id ? 'selected' : '' }}>
                                                    #{{ $att->id }} — {{ $att->status ?? 'Recorded' }} ({{ $att->clock_in ?? $att->scheduled_in ?? $att->created_at?->toDateString() }})
                                                </option>
                                            @endforeach
                                        </select>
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
                            <x-adminlte-button class="btn-flat" type="submit" label="Submit Correction Request" theme="success" icon="fas fa-paper-plane"/>
                        </x-slot>
                    </x-adminlte-card>
                </form>

                <x-adminlte-card title="My Regularization Requests" theme="default" icon="fas fa-sm fa-list" collapsible>
                    <div class="table-responsive">
                        <table class="table table-hover table-sm mb-0">
                            <thead>
                                <tr>
                                    <th>Target Date</th>
                                    <th>Requested Clock In</th>
                                    <th>Requested Clock Out</th>
                                    <th>Reason</th>
                                    <th>Status</th>
                                    <th>Reviewer</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($regularizations as $reg)
                                    @php
                                        $pillClass = match ($reg->status) {
                                            'approved' => 'ap-pill-success',
                                            'rejected' => 'ap-pill-danger',
                                            default => 'ap-pill-warning',
                                        };
                                    @endphp
                                    <tr>
                                        <td class="tabular-nums font-weight-bold">{{ $reg->target_date?->format('Y-m-d') ?? '-' }}</td>
                                        <td class="tabular-nums">{{ $reg->requested_clock_in ? \Carbon\Carbon::parse($reg->requested_clock_in)->format('Y-m-d H:i') : '-' }}</td>
                                        <td class="tabular-nums">{{ $reg->requested_clock_out ? \Carbon\Carbon::parse($reg->requested_clock_out)->format('Y-m-d H:i') : '-' }}</td>
                                        <td>{{ \Illuminate\Support\Str::limit($reg->reason, 60) }}</td>
                                        <td>
                                            <span class="ap-pill {{ $pillClass }}">{{ ucfirst((string) $reg->status) }}</span>
                                        </td>
                                        <td>{{ $reg->reviewer?->name ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">
                                            You have not submitted any attendance regularization requests yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-adminlte-card>
            @endif
        </div>
    </div>
@stop
