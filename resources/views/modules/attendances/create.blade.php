@extends('lapdash::master')

@section('adminlte_css')
@stop

@section('classes_body'){{ 'login-page' }}@stop

@section('body')
    @php
        $tz = config('app.timezone', 'Asia/Kuala_Lumpur');
        $now = \Carbon\Carbon::now($tz);
    @endphp
    <div class="ap-kiosk-box">
        <div class="card ap-auth-card mb-0">
            {{-- Terminal Header --}}
            <div class="ap-auth-header">
                <div class="ap-brand-row">
                    <div class="ap-brand-mark">
                        @if (config('adminlte.auth_logo.enabled', false))
                            <img src="{{ asset(config('adminlte.auth_logo.img.path')) }}"
                                alt="{{ config('adminlte.auth_logo.img.alt') }}"
                                class="ap-brand-logo {{ config('adminlte.auth_logo.img.class', '') }}">
                        @else
                            <img src="{{ asset(config('adminlte.logo_img')) }}"
                                alt="{{ config('adminlte.logo_img_alt') }}"
                                class="ap-brand-logo">
                        @endif
                        <div>
                            <div class="ap-brand-title">{{ \App\Helpers\Helper::companyName() }}</div>
                            <div class="ap-brand-subtitle">Attendance Terminal</div>
                        </div>
                    </div>
                    <span class="ap-terminal-pill">
                        <span class="ap-terminal-dot" aria-hidden="true"></span>
                        Terminal Ready
                    </span>
                </div>
            </div>

            {{-- Card Body --}}
            <div class="card-body">
                {{-- Live Digital Clock --}}
                <div class="ap-clock-panel">
                    <div id="kiosk-clock" class="ap-clock-time tabular-nums" data-timezone="{{ $tz }}">
                        {{ $now->format('h:i:s A') }}
                    </div>
                    <div id="kiosk-date" class="ap-clock-date">
                        {{ $now->format('l, d F Y') }}
                    </div>
                </div>

                @include('flash::message')

                <form class="form" action="{{ route('welcome.store') }}" method="post">
                    @csrf
                    <div class="form-group mb-3">
                        <label for="people_no" class="ap-kiosk-input-label">
                            <span>Staff ID</span>
                            <span class="ap-kiosk-hint">Scan badge or enter Staff No</span>
                        </label>
                        <input
                            id="people_no"
                            type="text"
                            name="people_no"
                            class="form-control ap-kiosk-input @error('people_no') is-invalid @enderror"
                            value="{{ old('people_no') }}"
                            placeholder="e.g. EMP-001"
                            autocomplete="off"
                            autofocus
                        >
                        @error('people_no')
                            <span class="invalid-feedback" role="alert">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>

                    <div class="row">
                        <div class="col-6 pr-2">
                            <button type="submit" name="clock_in" value="in" class="btn btn-success btn-block ap-kiosk-btn">
                                <i class="fas fa-sign-in-alt" aria-hidden="true"></i>
                                <span>Clock In</span>
                            </button>
                        </div>
                        <div class="col-6 pl-2">
                            <button type="submit" name="clock_out" value="out" class="btn btn-danger btn-block ap-kiosk-btn">
                                <i class="fas fa-sign-out-alt" aria-hidden="true"></i>
                                <span>Clock Out</span>
                            </button>
                        </div>
                    </div>
                </form>

                <div class="text-center mt-4 pt-3 border-top">
                    <a href="{{ route('login') }}" class="text-muted small font-weight-semibold">
                        <i class="fas fa-user-shield mr-1" aria-hidden="true"></i>Management Sign In
                    </a>
                </div>
            </div>

            {{-- Card Footer --}}
            <div class="ap-auth-footer">
                <div>
                    <strong>{{ date('Y') . ' ' . config('app.name') }}</strong>
                    by <a href="https://mushmero.com" target="_blank" rel="noopener noreferrer">Mushmero</a>
                </div>
                <div class="text-xs mt-1">Version {{ App\Helpers\Helper::appVer() }}</div>
            </div>
        </div>
    </div>
@stop

@section('adminlte_js')
    @stack('js')
    @yield('js')
@stop
