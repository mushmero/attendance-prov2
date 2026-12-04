@extends('lapdash::master')

@section('adminlte_css_pre')
    <link rel="stylesheet" href="{{ asset('vendor/icheck-bootstrap/icheck-bootstrap.min.css') }}">
@stop

@php( $login_url = View::getSection('login_url') ?? config('adminlte.login_url', 'login') )
@php( $register_url = View::getSection('register_url') ?? config('adminlte.register_url', 'register') )
@php( $password_reset_url = View::getSection('password_reset_url') ?? config('adminlte.password_reset_url', 'password/reset') )

@if (config('adminlte.use_route_url', false))
    @php( $login_url = $login_url ? route($login_url) : '' )
    @php( $register_url = $register_url ? route($register_url) : '' )
    @php( $password_reset_url = $password_reset_url ? route($password_reset_url) : '' )
@else
    @php( $login_url = $login_url ? url($login_url) : '' )
    @php( $register_url = $register_url ? url($register_url) : '' )
    @php( $password_reset_url = $password_reset_url ? url($password_reset_url) : '' )
@endif

@section('classes_body'){{ 'login-page' }}@stop

@section('body')
    <div class="ap-login-box">
        <div class="card ap-auth-card mb-0">
            {{-- Header --}}
            <div class="ap-auth-header">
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
                        <div class="ap-brand-subtitle">Sign in to your workspace</div>
                    </div>
                </div>
            </div>

            {{-- Body --}}
            <div class="card-body">
                @include('flash::message')

                <form action="{{ $login_url }}" method="post">
                    @csrf

                    {{-- Email field --}}
                    <div class="form-group mb-3">
                        <label for="email" class="ap-kiosk-input-label">{{ __('adminlte::adminlte.email') }}</label>
                        <div class="input-group">
                            <input
                                id="email"
                                type="email"
                                name="email"
                                class="form-control @error('email') is-invalid @enderror"
                                value="{{ old('email') }}"
                                placeholder="{{ __('adminlte::adminlte.email') }}"
                                autocomplete="email"
                                autofocus
                            >
                            <div class="input-group-append">
                                <div class="input-group-text">
                                    <span class="fas fa-envelope {{ config('adminlte.classes_auth_icon', '') }}"></span>
                                </div>
                            </div>
                            @error('email')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>
                    </div>

                    {{-- Password field --}}
                    <div class="form-group mb-3">
                        <label for="password" class="ap-kiosk-input-label">{{ __('adminlte::adminlte.password') }}</label>
                        <div class="input-group">
                            <input
                                id="password"
                                type="password"
                                name="password"
                                class="form-control @error('password') is-invalid @enderror"
                                placeholder="{{ __('adminlte::adminlte.password') }}"
                                autocomplete="current-password"
                            >
                            <div class="input-group-append">
                                <button
                                    type="button"
                                    class="btn btn-outline-secondary ap-password-toggle js-toggle-password"
                                    data-target="#password"
                                    aria-label="Toggle password visibility"
                                >
                                    <span class="fas fa-eye" aria-hidden="true"></span>
                                </button>
                            </div>
                            @error('password')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>
                    </div>

                    {{-- Remember & Submit --}}
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="icheck-primary" title="{{ __('adminlte::adminlte.remember_me_hint') }}">
                            <input type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                            <label for="remember" class="mb-0">
                                {{ __('adminlte::adminlte.remember_me') }}
                            </label>
                        </div>

                        @if($password_reset_url)
                            <a href="{{ $password_reset_url }}" class="small font-weight-medium">
                                {{ __('adminlte::adminlte.i_forgot_my_password') }}
                            </a>
                        @endif
                    </div>

                    <button type="submit" class="btn btn-block {{ config('adminlte.classes_auth_btn', 'btn-primary') }} ap-kiosk-btn">
                        <span class="fas fa-sign-in-alt" aria-hidden="true"></span>
                        <span>{{ __('adminlte::adminlte.sign_in') }}</span>
                    </button>
                </form>

                @if($register_url)
                    <p class="mt-3 mb-0 text-center small">
                        <a href="{{ $register_url }}">
                            {{ __('adminlte::adminlte.register_a_new_membership') }}
                        </a>
                    </p>
                @endif

                <div class="text-center mt-4 pt-3 border-top">
                    <a href="{{ url('/') }}" class="text-muted small font-weight-semibold">
                        <i class="fas fa-arrow-left mr-1" aria-hidden="true"></i>Back to Attendance Kiosk
                    </a>
                </div>
            </div>

            {{-- Footer --}}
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
