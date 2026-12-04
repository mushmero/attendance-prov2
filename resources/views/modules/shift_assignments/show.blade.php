@extends('lapdash::page')

@section(config('adminlte.title'), 'AdminLTE')

@section('content_header')
    <h1 class="m-0 text-dark">{{ $title }}</h1>
@stop

@section('content')
    @php
        $typeLabel = class_basename((string) $data->assignable_type);
        $targetName = match ($data->assignable_type) {
            \App\Models\People::class => $data->assignable?->fullname
                ? $data->assignable->fullname.' ('.$data->assignable->people_no.')'
                : '#'.$data->assignable_id,
            \App\Models\Departments::class, \App\Models\Units::class => $data->assignable?->name ?? '#'.$data->assignable_id,
            default => '#'.$data->assignable_id,
        };
    @endphp
    <div class="row">
        <div class="col-12">
            <x-adminlte-card title="{{ $table_title }}" theme="default" icon="fas fa-sm fa-user-clock" collapsible>
                <div class="row">
                    <div class="col-12 col-md-6">
                        <x-adminlte-input name="shift" label="Shift" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->shift ? $data->shift->name.' ('.substr((string) $data->shift->start_time, 0, 5).' - '.substr((string) $data->shift->end_time, 0, 5).')' : '' }}" readonly/>
                        <div class="form-group row">
                            <label class="col-md-4 control-label">Target Type</label>
                            <div class="col-md-8 d-flex align-items-center">
                                <span class="ap-pill ap-pill-neutral">{{ $typeLabel }}</span>
                            </div>
                        </div>
                        <x-adminlte-input name="target" label="Target" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $targetName }}" readonly/>
                    </div>
                    <div class="col-12 col-md-6">
                        <x-adminlte-input name="effective_from" label="Effective From" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->effective_from?->format('Y-m-d') }}" readonly/>
                        <x-adminlte-input name="effective_to" label="Effective To" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->effective_to?->format('Y-m-d') ?? 'Ongoing' }}" readonly/>
                    </div>
                </div>
                <x-slot name="footerSlot">
                    <a href="{{ route('shift_assignments') }}">
                        <x-adminlte-button class="btn-flat" label="{{ __('adminlte::adminlte.back') }}" theme="default" icon="fas fa-chevron-left"/>
                    </a>
                    <a href="{{ route('shift_assignments.edit', $data->id) }}">
                        <x-adminlte-button class="btn-flat" label="Edit" theme="primary" icon="fas fa-edit"/>
                    </a>
                </x-slot>
            </x-adminlte-card>
        </div>
    </div>
@stop
