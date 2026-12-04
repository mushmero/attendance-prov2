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
                <div class="row mb-3">
                    @forelse ($leaveBalances as $balance)
                        @php
                            $remaining = (float) ($balance->remaining_days ?? max(0, (float) $balance->entitled_days + (float) $balance->carried_over_days - (float) $balance->used_days));
                        @endphp
                        <div class="col-12 col-sm-6 col-md-3 mb-2">
                            <div class="card h-100 mb-0">
                                <div class="card-body py-3">
                                    <div class="text-muted small font-weight-bold text-uppercase">
                                        {{ $balance->leaveType?->name ?? 'Leave' }}
                                    </div>
                                    <div class="h3 font-weight-bold tabular-nums my-1 text-dark">
                                        {{ number_format($remaining, 1) }} <small class="text-muted font-weight-normal" style="font-size: 0.875rem;">days left</small>
                                    </div>
                                    <div class="small text-muted tabular-nums">
                                        Used {{ number_format((float) $balance->used_days, 1) }} / {{ number_format((float) $balance->entitled_days + (float) $balance->carried_over_days, 1) }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12">
                            <div class="alert alert-light border mb-0 small text-muted">
                                No leave balances initialized for the current year.
                            </div>
                        </div>
                    @endforelse
                </div>

                <form action="{{ route('ess.leaves.store') }}" method="post" enctype="multipart/form-data">
                    @csrf
                    <x-adminlte-card title="Request Leave" theme="default" icon="fas fa-sm fa-calendar-plus" collapsible>
                        <div class="row">
                            <div class="col-12 col-md-6">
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
                            <x-adminlte-button class="btn-flat" type="submit" label="Submit Leave Request" theme="success" icon="fas fa-paper-plane"/>
                        </x-slot>
                    </x-adminlte-card>
                </form>

                <x-adminlte-card title="My Leave Requests" theme="default" icon="fas fa-sm fa-list" collapsible>
                    <div class="table-responsive">
                        <table class="table table-hover table-sm mb-0">
                            <thead>
                                <tr>
                                    <th>Leave Type</th>
                                    <th>Period</th>
                                    <th class="text-right">Days</th>
                                    <th>Half Day</th>
                                    <th>Reason</th>
                                    <th>Status</th>
                                    <th>Reviewer</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($leaveRequests as $leave)
                                    @php
                                        $pillClass = match ($leave->status) {
                                            'approved' => 'ap-pill-success',
                                            'rejected' => 'ap-pill-danger',
                                            'cancelled' => 'ap-pill-neutral',
                                            default => 'ap-pill-warning',
                                        };
                                    @endphp
                                    <tr>
                                        <td class="font-weight-bold">{{ $leave->leaveType?->name ?? '-' }}</td>
                                        <td class="tabular-nums">
                                            {{ $leave->start_date?->format('Y-m-d') }} – {{ $leave->end_date?->format('Y-m-d') }}
                                        </td>
                                        <td class="text-right tabular-nums">{{ number_format((float) $leave->total_days, 1) }}</td>
                                        <td>{{ strtoupper((string) ($leave->half_day ?? 'none')) }}</td>
                                        <td>{{ \Illuminate\Support\Str::limit($leave->reason, 60) }}</td>
                                        <td>
                                            <span class="ap-pill {{ $pillClass }}">{{ ucfirst((string) $leave->status) }}</span>
                                        </td>
                                        <td>{{ $leave->reviewer?->name ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">
                                            You have not submitted any leave requests yet.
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
