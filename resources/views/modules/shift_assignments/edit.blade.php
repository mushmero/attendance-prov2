@extends('lapdash::page')

@section(config('adminlte.title'), 'AdminLTE')

@section('content_header')
    <h1 class="m-0 text-dark">{{ $title }}</h1>
@stop

@section('content')
    @php
        $rawType = old('assignable_type', $data->assignable_type ?? 'people');
        $selectedType = match ($rawType) {
            \App\Models\People::class, 'people' => 'people',
            \App\Models\Departments::class, 'department', 'departments' => 'department',
            \App\Models\Units::class, 'unit', 'units' => 'unit',
            default => 'people',
        };
        $selectedAssignableId = (string) old('assignable_id', $data->assignable_id ?? '');
        $selectedShiftId = (string) old('shift_id', $data->shift_id ?? '');
        $assignableOptions = [
            'people' => $people->map(fn ($p) => [
                'id' => (string) $p->id,
                'label' => trim($p->fullname.' ('.$p->people_no.')'),
            ])->values(),
            'department' => $departments->map(fn ($d) => [
                'id' => (string) $d->id,
                'label' => $d->name,
            ])->values(),
            'unit' => $units->map(fn ($u) => [
                'id' => (string) $u->id,
                'label' => $u->name,
            ])->values(),
        ];
        $initialTargets = $assignableOptions[$selectedType] ?? [];
    @endphp
    <div class="row">
        <div class="col-12">
            @include('flash::message')
            <form class="form js-shift-assignment-form" action="{{ route('shift_assignments.update', $data->id) }}" method="post">
                @method('put')
                @csrf
                <x-adminlte-card title="{{ $table_title }}" theme="default" icon="fas fa-sm fa-user-clock" collapsible>
                    <div class="row">
                        <div class="col-12 col-md-6">
                            <div class="form-group row">
                                <label for="shift_id" class="col-md-4 control-label">Shift <span class="text-danger">*</span></label>
                                <div class="col-md-8">
                                    <select id="shift_id" name="shift_id" class="form-control @error('shift_id') is-invalid @enderror" required>
                                        <option value="">-- Select Shift --</option>
                                        @foreach ($shifts as $shift)
                                            <option value="{{ $shift->id }}" {{ $selectedShiftId === (string) $shift->id ? 'selected' : '' }}>
                                                {{ $shift->name }} ({{ substr((string) $shift->start_time, 0, 5) }} - {{ substr((string) $shift->end_time, 0, 5) }})
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('shift_id')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="form-group row">
                                <label for="assignable_type" class="col-md-4 control-label">Assign To Type <span class="text-danger">*</span></label>
                                <div class="col-md-8">
                                    <select id="assignable_type" name="assignable_type" class="form-control @error('assignable_type') is-invalid @enderror" required>
                                        <option value="people" {{ $selectedType === 'people' ? 'selected' : '' }}>Person (Individual)</option>
                                        <option value="department" {{ $selectedType === 'department' ? 'selected' : '' }}>Department</option>
                                        <option value="unit" {{ $selectedType === 'unit' ? 'selected' : '' }}>Unit</option>
                                    </select>
                                    @error('assignable_type')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="form-group row">
                                <label for="assignable_id" class="col-md-4 control-label">Target <span class="text-danger">*</span></label>
                                <div class="col-md-8">
                                    <select id="assignable_id"
                                        name="assignable_id"
                                        class="form-control @error('assignable_id') is-invalid @enderror"
                                        data-options='@json($assignableOptions)'
                                        data-selected="{{ $selectedAssignableId }}"
                                        required>
                                        <option value="">-- Select Target --</option>
                                        @foreach ($initialTargets as $target)
                                            <option value="{{ $target['id'] }}" {{ $selectedAssignableId === $target['id'] ? 'selected' : '' }}>
                                                {{ $target['label'] }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('assignable_id')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <x-adminlte-input name="effective_from" type="date" label="Effective From" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->effective_from?->format('Y-m-d') }}" required enable-old-support/>
                            <x-adminlte-input name="effective_to" type="date" label="Effective To" class="tabular-nums" fgroup-class="row" label-class="col-md-4 control-label" igroup-class="col-md-8" value="{{ $data->effective_to?->format('Y-m-d') }}" enable-old-support/>
                            <div class="row">
                                <div class="col-md-8 offset-md-4">
                                    <small class="text-muted">Leave Effective To blank for an ongoing assignment.</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <x-slot name="footerSlot">
                        <a href="{{ route('shift_assignments') }}">
                            <x-adminlte-button class="btn-flat" label="{{ __('adminlte::adminlte.back') }}" theme="default" icon="fas fa-chevron-left"/>
                        </a>
                        <x-adminlte-button class="btn-flat" type="submit" label="Submit" theme="success" icon="fas fa-lg fa-save"/>
                    </x-slot>
                </x-adminlte-card>
            </form>
        </div>
    </div>
@stop
