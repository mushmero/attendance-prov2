@extends('lapdash::page')

@section(config('adminlte.title'), 'AdminLTE')

@section('content_header')
    <h1 class="m-0 text-dark">{{ $title }}</h1>
@stop

@section('content')
    <div class="row">
        <div class="col-12 col-lg-7">
            @include('flash::message')

            <x-adminlte-card title="{{ $table_title }}" theme="default" icon="fas fa-sm fa-file-import" collapsible>
                <x-slot name="toolsSlot">
                    <a href="{{ route('people_import.template') }}">
                        <x-adminlte-button class="btn-sm btn-flat" label="Download Template" theme="primary" icon="fas fa-download"/>
                    </a>
                </x-slot>

                <form action="{{ route('people_import.store') }}" method="post" enctype="multipart/form-data">
                    @csrf
                    <div class="form-group">
                        <label for="file" class="control-label">Spreadsheet File <span class="text-danger">*</span></label>
                        <input id="file" type="file" name="file" accept=".xlsx,.xls,.csv" class="form-control-file @error('file') is-invalid @enderror" required>
                        <small class="form-text text-muted">Accepted formats: .xlsx, .xls, .csv (max 5 MB).</small>
                        @error('file')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-flex align-items-center mt-3" style="gap: 0.5rem;">
                        <x-adminlte-button class="btn-flat" type="submit" label="Upload &amp; Import" theme="success" icon="fas fa-upload"/>
                        <a href="{{ route('people') }}">
                            <x-adminlte-button class="btn-flat" label="{{ __('adminlte::adminlte.back') }}" theme="default" icon="fas fa-chevron-left"/>
                        </a>
                    </div>
                </form>
            </x-adminlte-card>
        </div>

        <div class="col-12 col-lg-5">
            <x-adminlte-card title="Template Columns Guide" theme="default" icon="fas fa-sm fa-info-circle" collapsible>
                <p class="small text-muted mb-2">
                    Download the Excel template for the exact column headers. Existing levels, departments, units, and branches are matched by name, tag, or code.
                </p>
                <ul class="list-unstyled small mb-0">
                    <li class="mb-1"><code>fullname</code> — <span class="text-danger">Required</span></li>
                    <li class="mb-1"><code>level</code> — <span class="text-danger">Required</span> (name or tag)</li>
                    <li class="mb-1"><code>department</code> — Optional (name or tag)</li>
                    <li class="mb-1"><code>unit</code> — Optional (name or tag)</li>
                    <li class="mb-1"><code>branch</code> — Optional (name or code)</li>
                    <li class="mb-1"><code>gender</code> — Optional (Male, Female, Prefer Not To Say)</li>
                    <li class="mb-1"><code>employment_status</code> — Optional (active, probation, suspended, resigned)</li>
                    <li><code>joined_at</code> — Optional (YYYY-MM-DD)</li>
                </ul>
            </x-adminlte-card>
        </div>
    </div>

    @if (!empty(session('import_errors')))
        <div class="row">
            <div class="col-12">
                <x-adminlte-card title="Import Row Errors" theme="default" icon="fas fa-sm fa-exclamation-triangle" collapsible>
                    <div class="table-responsive">
                        <table class="table table-hover table-sm mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 100px;">Row #</th>
                                    <th>Validation Message</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach (session('import_errors') as $err)
                                    <tr>
                                        <td class="tabular-nums font-weight-bold">{{ $err['row'] ?? '-' }}</td>
                                        <td class="text-danger">{{ $err['message'] ?? 'Validation failed.' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-adminlte-card>
            </div>
        </div>
    @endif
@stop
