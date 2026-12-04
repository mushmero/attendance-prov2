@extends('lapdash::page')

@section(config('adminlte.title'), 'AdminLTE')

@section('content_header')
    <h1 class="m-0 text-dark">{{ $title }}</h1>
@stop

@section('content')
    <div class="row">
        <div class="col-12">
            @include('flash::message')
            <form class="form" action="{{ route('people.update',$data->id) }}" method="post">
                @method('put')
                @csrf
                    <x-adminlte-card title="{{ $table_title }} {{ $data->name }}" theme="default" icon="fas fa-sm fa-user-alt" collapsible>
                        <div class="row">
                            <div class="col-12 col-md-6">
                                <x-adminlte-input name="fullname" label="Full Name" fgroup-class="row" label-class="col-md-2 control-label" igroup-class="col-md-10" value="{{ $data->fullname }}" required enable-old-support/>
                                <x-adminlte-input name="address" label="Address" fgroup-class="row" label-class="col-md-2 control-label" igroup-class="col-md-10" value="{{ $data->address }}" enable-old-support/>
                                <x-adminlte-input name="postal_code" label="Postal Code" fgroup-class="row" label-class="col-md-2 control-label" igroup-class="col-md-10" value="{{ $data->postal_code }}" enable-old-support/>
                                <x-adminlte-select2 id="country" name="country" label="Country" fgroup-class="row" label-class="col-md-2 control-label"  igroup-class="col-md-10" igroup-size="md" :config="$configCountry" enable-old-support>
                                    <option/>
                                    @foreach ($countries as $country_code => $country_name)
                                        <option value="{{ $country_code }}" {{ $data->country == $country_code? "selected" : "" }}>{{ $country_name }}</option>
                                    @endforeach
                                </x-adminlte-select2>
                                <x-adminlte-select2 id="department" name="department" label="Department" fgroup-class="row" label-class="col-md-2 control-label"  igroup-class="col-md-10" igroup-size="md" :config="$configDepartment" enable-old-support>
                                    <option/>
                                    @foreach ($departments as $department)
                                        <option value="{{ $department->id }}" {{ $data->department_id == $department->id ? "selected" : "" }}>{{ $department->name }}</option>
                                    @endforeach
                                </x-adminlte-select2>
                            </div>
                            <div class="col-12 col-md-6">
                                <x-adminlte-select2 id="gender" name="gender" label="Gender" fgroup-class="row" label-class="col-md-2 control-label"  igroup-class="col-md-10" igroup-size="md" :config="$configGender" enable-old-support>
                                    <option/>
                                    @foreach ($gender as $oneGender)
                                        <option value="{{ $oneGender }}" {{ $data->gender == $oneGender ? "selected" : "" }}>{{ $oneGender }}</option>
                                    @endforeach
                                </x-adminlte-select2>
                                <x-adminlte-input name="city" label="City" fgroup-class="row" label-class="col-md-2 control-label" igroup-class="col-md-10" value="{{ $data->city }}" enable-old-support/>
                                <x-adminlte-input name="state" label="State" fgroup-class="row" label-class="col-md-2 control-label" igroup-class="col-md-10" value="{{ $data->state }}" enable-old-support/>
                                <x-adminlte-select2 id="level" name="level" label="Level" fgroup-class="row" label-class="col-md-2 control-label"  igroup-class="col-md-10" igroup-size="md" :config="$configLevel" enable-old-support required>
                                    <option/>
                                    @foreach ($levels as $level)
                                        <option value="{{ $level->id }}" {{ $data->level_id == $level->id ? "selected" : "" }}>{{ $level->name }}</option>
                                    @endforeach
                                </x-adminlte-select2>
                                <x-adminlte-select2 id="unit" name="unit" label="Unit" fgroup-class="row" label-class="col-md-2 control-label"  igroup-class="col-md-10" igroup-size="md" :config="$configUnit" enable-old-support>
                                    <option/>
                                    @foreach ($units as $unit)
                                        <option value="{{ $unit->id }}" {{ $data->unit_id == $unit->id ? "selected" : "" }}>{{ $unit->name }}</option>
                                    @endforeach
                                </x-adminlte-select2>
                            </div>
                        </div>

                        <hr class="my-3">
                        <h6 class="text-muted text-uppercase font-weight-bold small mb-3">Organization &amp; Employment</h6>
                        <div class="row">
                            <div class="col-12 col-md-6">
                                <x-adminlte-select2 id="branch_id" name="branch_id" label="Branch" fgroup-class="row" label-class="col-md-2 control-label" igroup-class="col-md-10" igroup-size="md" :config="$configBranch" enable-old-support>
                                    <option/>
                                    @foreach ($branches as $branch)
                                        <option value="{{ $branch->id }}" {{ (string) old('branch_id', $data->branch_id) === (string) $branch->id ? 'selected' : '' }}>
                                            {{ $branch->name }} ({{ $branch->code }})
                                        </option>
                                    @endforeach
                                </x-adminlte-select2>

                                <x-adminlte-select2 id="supervisor_id" name="supervisor_id" label="Supervisor" fgroup-class="row" label-class="col-md-2 control-label" igroup-class="col-md-10" igroup-size="md" :config="$configSupervisor" enable-old-support>
                                    <option/>
                                    @foreach ($supervisors as $supervisor)
                                        <option value="{{ $supervisor->id }}" {{ (string) old('supervisor_id', $data->supervisor_id) === (string) $supervisor->id ? 'selected' : '' }}>
                                            {{ $supervisor->fullname }} ({{ $supervisor->people_no }})
                                        </option>
                                    @endforeach
                                </x-adminlte-select2>

                                <x-adminlte-select2 id="account_user_id" name="account_user_id" label="Login Account" fgroup-class="row" label-class="col-md-2 control-label" igroup-class="col-md-10" igroup-size="md" :config="$configAccountUser" enable-old-support>
                                    <option/>
                                    @foreach ($accountUsers as $accountUser)
                                        <option value="{{ $accountUser->id }}" {{ (string) old('account_user_id', $data->account_user_id) === (string) $accountUser->id ? 'selected' : '' }}>
                                            {{ $accountUser->name }} ({{ $accountUser->email }})
                                        </option>
                                    @endforeach
                                </x-adminlte-select2>
                            </div>

                            <div class="col-12 col-md-6">
                                <div class="form-group row">
                                    <label for="employment_status" class="col-md-2 control-label">Status</label>
                                    <div class="col-md-10">
                                        @php $selectedStatus = old('employment_status', $data->employment_status ?? 'active'); @endphp
                                        <select id="employment_status" name="employment_status" class="form-control @error('employment_status') is-invalid @enderror">
                                            @foreach ($employmentStatuses as $statusOption)
                                                <option value="{{ $statusOption }}" {{ $selectedStatus === $statusOption ? 'selected' : '' }}>
                                                    {{ ucfirst($statusOption) }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('employment_status')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <x-adminlte-input name="joined_at" type="date" label="Joined Date" class="tabular-nums" fgroup-class="row" label-class="col-md-2 control-label" igroup-class="col-md-10" value="{{ old('joined_at', optional($data->joined_at)->format('Y-m-d')) }}" enable-old-support/>
                            </div>
                        </div>
                        <x-slot name="footerSlot">
                            <a href="{{ route('people') }}">
                                <x-adminlte-button class="btn-flat" label="{{ __('adminlte::adminlte.back') }}" theme="default" icon="fas fa-chevron-left"/>
                            </a>
                            <x-adminlte-button class="btn-flat" type="submit" label="Submit" theme="success" icon="fas fa-lg fa-save"/>
                        </x-slot>
                </x-adminlte-card>
            </form>
        </div>
    </div>
@stop