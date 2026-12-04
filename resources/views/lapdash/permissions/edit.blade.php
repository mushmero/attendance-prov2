@extends('lapdash::page')

@section(config('adminlte.title'), 'AdminLTE')

@section('content_header')
    <h1 class="m-0 text-dark">Permissions Management</h1>
@stop
@section('plugins.Select2', true)

@section('content')
    @php
        $selectedModule = old('modules', $permission->name);
    @endphp
    <div class="row">
        <div class="col-12 col-md-8 col-lg-6">
            @include('flash::message')
            <form class="form" action="{{ route('permissions.update', $permission->id) }}" method="post">
                @method('put')
                @csrf
                <x-adminlte-card title="Edit Permission: {{ $permission->name }}" theme="default" icon="fas fa-sm fa-user-shield" collapsible>
                    <x-adminlte-select2 id="modules" name="modules" label="Route Permission" fgroup-class="mb-0" igroup-size="md" :config="$config" required enable-old-support>
                        <option/>
                        @foreach ($modules as $module)
                            <option value="{{ $module }}" {{ $selectedModule === $module ? 'selected' : '' }}>{{ $module }}</option>
                        @endforeach
                    </x-adminlte-select2>
                    @error('modules')
                        <div class="text-danger small mt-2">{{ $message }}</div>
                    @enderror
                    <small class="form-text text-muted mt-2">
                        Update the route permission key mapped to this permission record.
                    </small>

                    <x-slot name="footerSlot">
                        <a href="{{ route('permissions') }}">
                            <x-adminlte-button class="btn-flat" label="{{ __('adminlte::adminlte.back') }}" theme="default" icon="fas fa-chevron-left"/>
                        </a>
                        <x-adminlte-button class="btn-flat" type="submit" label="Update Permission" theme="success" icon="fas fa-lg fa-save"/>
                    </x-slot>
                </x-adminlte-card>
            </form>
        </div>
    </div>
@stop
