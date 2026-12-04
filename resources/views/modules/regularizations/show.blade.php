@extends('lapdash::page')

@section(config('adminlte.title'), 'AdminLTE')

@section('content_header')
    <h1 class="m-0 text-dark">{{ $title }}</h1>
@stop

@section('content')
    @php
        $statusPillClass = match ($data->status) {
            'approved' => 'ap-pill-success',
            'rejected' => 'ap-pill-danger',
            default => 'ap-pill-warning',
        };
        $hasModuleAccess = \App\Helpers\Helper::urlHasPermission('regularizations');
        $canApprove = $hasModuleAccess && (auth()->user()?->can('regularizations.approve') ?? false);
        $canReject = $hasModuleAccess && (auth()->user()?->can('regularizations.reject') ?? false);
        $canDownloadAttachment = $hasModuleAccess && (auth()->user()?->can('regularizations.attachment') ?? false);
    @endphp
    <div class="row">
        <div class="col-12">
            @include('flash::message')
            <x-adminlte-card title="{{ $table_title }}" theme="default" icon="fas fa-sm fa-user-edit" collapsible>
                <div class="row">
                    <div class="col-12 col-md-6">
                        <x-adminlte-input name="staff" label="Staff" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->person->fullname ?? '-' }}" readonly/>
                        <x-adminlte-input name="target_date" label="Target Date" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->target_date->toDateString() }}" readonly/>
                        <x-adminlte-input name="requested_clock_in" label="Requested Clock In" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->requested_clock_in?->format('Y-m-d H:i') ?? '-' }}" readonly/>
                        <x-adminlte-input name="requested_clock_out" label="Requested Clock Out" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->requested_clock_out?->format('Y-m-d H:i') ?? '-' }}" readonly/>

                        <div class="form-group row">
                            <label class="col-md-4 control-label">Status</label>
                            <div class="col-md-8 d-flex align-items-center">
                                <span class="ap-pill {{ $statusPillClass }}">
                                    {{ ucfirst($data->status) }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="form-group row">
                            <label class="col-md-4 control-label">Reason</label>
                            <div class="col-md-8">
                                <textarea class="form-control" rows="3" readonly>{{ $data->reason }}</textarea>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label class="col-md-4 control-label">Attachment</label>
                            <div class="col-md-8 d-flex align-items-center">
                                @if ($data->attachment_path && $canDownloadAttachment)
                                    <a href="{{ route('regularizations.attachment', $data->id) }}" class="btn btn-sm btn-outline-primary btn-flat">
                                        <i class="fas fa-download mr-1" aria-hidden="true"></i> Download Attachment
                                    </a>
                                @elseif ($data->attachment_path)
                                    <span class="text-muted small">Attachment uploaded (download restricted)</span>
                                @else
                                    <span class="text-muted small">None</span>
                                @endif
                            </div>
                        </div>

                        <x-adminlte-input name="reviewer" label="Reviewed By" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->reviewer->name ?? '-' }}" readonly/>
                        <x-adminlte-input name="reviewed_at" label="Reviewed At" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->reviewed_at?->format('Y-m-d H:i') ?? '-' }}" readonly/>

                        @if ($data->review_notes)
                            <div class="form-group row">
                                <label class="col-md-4 control-label">Review Notes</label>
                                <div class="col-md-8">
                                    <textarea class="form-control" rows="2" readonly>{{ $data->review_notes }}</textarea>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                @if ($data->status === 'pending' && ($canApprove || $canReject))
                    <hr class="my-3">
                    <div class="row">
                        <div class="col-12">
                            <h6 class="font-weight-bold mb-3">Workflow Actions</h6>
                            <div class="d-flex flex-wrap align-items-start" style="gap: 1rem;">
                                @if ($canApprove)
                                    <form action="{{ route('regularizations.approve', $data->id) }}" method="post" class="d-flex flex-wrap align-items-center" style="gap: 0.5rem;">
                                        @csrf
                                        <input type="text" name="review_notes" class="form-control form-control-sm" style="width: 220px;" placeholder="Optional approval notes">
                                        <button type="submit" class="btn btn-sm btn-success btn-flat">
                                            <i class="fas fa-check mr-1" aria-hidden="true"></i> Approve &amp; Recalculate
                                        </button>
                                    </form>
                                @endif

                                @if ($canReject)
                                    <form action="{{ route('regularizations.reject', $data->id) }}" method="post" class="d-flex flex-wrap align-items-center js-confirm-action" data-confirm="Reject this regularization request?" data-confirm-title="Reject Regularization" data-confirm-button="Yes, reject" style="gap: 0.5rem;">
                                        @csrf
                                        <input type="text" name="review_notes" class="form-control form-control-sm" style="width: 220px;" placeholder="Optional rejection reason">
                                        <button type="submit" class="btn btn-sm btn-danger btn-flat">
                                            <i class="fas fa-times mr-1" aria-hidden="true"></i> Reject
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                <x-slot name="footerSlot">
                    <a href="{{ route('regularizations') }}">
                        <x-adminlte-button class="btn-flat" label="{{ __('adminlte::adminlte.back') }}" theme="default" icon="fas fa-chevron-left"/>
                    </a>
                </x-slot>
            </x-adminlte-card>
        </div>
    </div>
@stop
