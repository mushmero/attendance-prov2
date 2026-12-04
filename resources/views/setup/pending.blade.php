@extends('lapdash::master')

@section('title', 'Setup Pending')

@section('classes_body'){{ 'login-page' }}@stop

@section('body')
    <div class="ap-setup-pending-shell">
        <div class="card ap-auth-card mb-0">
            {{-- Header --}}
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
                            <div class="ap-brand-title">{!! config('adminlte.title') !!}</div>
                            <div class="ap-brand-subtitle">System Initialization</div>
                        </div>
                    </div>

                    <span class="ap-pill ap-pill-warning">
                        <i class="fas fa-clock" aria-hidden="true"></i>
                        Setup Pending
                    </span>
                </div>
            </div>

            {{-- Body --}}
            <div class="card-body text-center py-4 px-4">
                <div class="ap-setup-pending-icon" aria-hidden="true">
                    <i class="fas fa-user-shield"></i>
                </div>

                <h1 class="h5 font-weight-bold mb-2" style="color: var(--ap-ink-heading);">
                    Initial Environment Setup Pending
                </h1>
                <p class="text-muted small mb-4">
                    This workspace has not been initialized yet. Only a <strong>Superadmin</strong> can complete the
                    one-time environment setup. Please contact your administrator or sign out and sign in as a Superadmin.
                </p>

                <form action="{{ route('logout') }}" method="POST" class="mb-0">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-block font-weight-semibold py-2">
                        <i class="fas fa-sign-out-alt mr-2" aria-hidden="true"></i>
                        Sign Out
                    </button>
                </form>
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
