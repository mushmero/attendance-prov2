@extends('lapdash::page')

@section(config('adminlte.title'), 'AdminLTE')

@section('content_header')
    @php
        $overallHealthy = ($health['status'] ?? 'degraded') === 'healthy';
    @endphp
    <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 0.75rem;">
        <h1 class="m-0 text-dark">{{ $title }}</h1>
        <span class="ap-pill {{ $overallHealthy ? 'ap-pill-success' : 'ap-pill-danger' }}">
            {{ $overallHealthy ? 'System Healthy' : 'System Degraded' }}
        </span>
    </div>
@stop

@section('content')
    @php
        $statusOk = ($health['status'] ?? 'degraded') === 'healthy';
        $dbOk = ($health['database'] ?? 'error') === 'ok';
        $cacheOk = ($health['cache'] ?? 'error') === 'ok';
        $offlineDevices = (int) ($health['offline_devices'] ?? 0);
        $offlineThreshold = (int) ($health['offline_threshold_minutes'] ?? 15);
        $pendingJobs = (int) ($health['pending_jobs'] ?? -1);
        $failedJobs = (int) ($health['failed_jobs'] ?? -1);
        $appTimezone = (string) ($health['app_timezone'] ?? 'UTC');
        $queueConnection = (string) ($health['queue_connection'] ?? 'sync');
        $logChannel = (string) ($health['log_channel'] ?? 'stack');
    @endphp

    <div class="row">
        <div class="col-12 col-sm-6 col-xl-3 mb-3">
            <div class="ap-kpi-card">
                <div class="ap-kpi-header">
                    <h2 class="ap-kpi-title">Overall Status</h2>
                    <span class="ap-kpi-icon" aria-hidden="true">
                        <i class="fas fa-heartbeat"></i>
                    </span>
                </div>
                <div class="ap-kpi-metrics align-items-end">
                    <div class="ap-kpi-metric">
                        <span class="ap-pill {{ $statusOk ? 'ap-pill-success' : 'ap-pill-danger' }}">
                            {{ $statusOk ? 'ok' : 'degraded' }}
                        </span>
                        <span class="ap-kpi-value">{{ ucfirst((string) ($health['status'] ?? 'degraded')) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3 mb-3">
            <div class="ap-kpi-card">
                <div class="ap-kpi-header">
                    <h2 class="ap-kpi-title">Database</h2>
                    <span class="ap-kpi-icon" aria-hidden="true">
                        <i class="fas fa-database"></i>
                    </span>
                </div>
                <div class="ap-kpi-metrics align-items-end">
                    <div class="ap-kpi-metric">
                        <span class="ap-pill {{ $dbOk ? 'ap-pill-success' : 'ap-pill-danger' }}">
                            {{ $dbOk ? 'ok' : 'degraded' }}
                        </span>
                        <span class="ap-kpi-value">{{ $dbOk ? 'Connected' : 'Error' }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3 mb-3">
            <div class="ap-kpi-card">
                <div class="ap-kpi-header">
                    <h2 class="ap-kpi-title">Cache Store</h2>
                    <span class="ap-kpi-icon" aria-hidden="true">
                        <i class="fas fa-bolt"></i>
                    </span>
                </div>
                <div class="ap-kpi-metrics align-items-end">
                    <div class="ap-kpi-metric">
                        <span class="ap-pill {{ $cacheOk ? 'ap-pill-success' : 'ap-pill-danger' }}">
                            {{ $cacheOk ? 'ok' : 'degraded' }}
                        </span>
                        <span class="ap-kpi-value">{{ $cacheOk ? 'Operational' : 'Error' }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3 mb-3">
            <div class="ap-kpi-card">
                <div class="ap-kpi-header">
                    <h2 class="ap-kpi-title">Offline Devices</h2>
                    <span class="ap-kpi-icon" aria-hidden="true">
                        <i class="fas fa-microchip"></i>
                    </span>
                </div>
                <div class="ap-kpi-metrics align-items-end">
                    <div class="ap-kpi-metric">
                        <span class="ap-pill {{ $offlineDevices > 0 ? 'ap-pill-warning' : 'ap-pill-success' }} tabular-nums">
                            Threshold {{ $offlineThreshold }} min
                        </span>
                        <span class="ap-kpi-value tabular-nums">{{ $offlineDevices }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12 col-sm-6 col-xl-3 mb-3">
            <div class="ap-kpi-card">
                <div class="ap-kpi-header">
                    <h2 class="ap-kpi-title">Pending Jobs</h2>
                    <span class="ap-kpi-icon" aria-hidden="true">
                        <i class="fas fa-layer-group"></i>
                    </span>
                </div>
                <div class="ap-kpi-metrics align-items-end">
                    <div class="ap-kpi-metric">
                        @if ($pendingJobs < 0)
                            <span class="ap-pill ap-pill-neutral">Unavailable</span>
                            <span class="ap-kpi-value tabular-nums">-</span>
                        @else
                            <span class="ap-pill {{ $pendingJobs > 0 ? 'ap-pill-warning' : 'ap-pill-success' }}">
                                {{ $pendingJobs > 0 ? 'Queued' : 'Clear' }}
                            </span>
                            <span class="ap-kpi-value tabular-nums">{{ $pendingJobs }}</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3 mb-3">
            <div class="ap-kpi-card">
                <div class="ap-kpi-header">
                    <h2 class="ap-kpi-title">Failed Jobs</h2>
                    <span class="ap-kpi-icon" aria-hidden="true">
                        <i class="fas fa-exclamation-triangle"></i>
                    </span>
                </div>
                <div class="ap-kpi-metrics align-items-end">
                    <div class="ap-kpi-metric">
                        @if ($failedJobs < 0)
                            <span class="ap-pill ap-pill-neutral">Unavailable</span>
                            <span class="ap-kpi-value tabular-nums">-</span>
                        @else
                            <span class="ap-pill {{ $failedJobs > 0 ? 'ap-pill-danger' : 'ap-pill-success' }}">
                                {{ $failedJobs > 0 ? 'degraded' : 'ok' }}
                            </span>
                            <span class="ap-kpi-value tabular-nums">{{ $failedJobs }}</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3 mb-3">
            <div class="ap-kpi-card">
                <div class="ap-kpi-header">
                    <h2 class="ap-kpi-title">App Timezone</h2>
                    <span class="ap-kpi-icon" aria-hidden="true">
                        <i class="fas fa-globe"></i>
                    </span>
                </div>
                <div class="ap-kpi-metrics align-items-end">
                    <div class="ap-kpi-metric">
                        <span class="ap-pill ap-pill-neutral">Default IANA</span>
                        <span class="ap-kpi-value" style="font-size: 1.25rem;">{{ $appTimezone }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3 mb-3">
            <div class="ap-kpi-card">
                <div class="ap-kpi-header">
                    <h2 class="ap-kpi-title">Queue &amp; Logging</h2>
                    <span class="ap-kpi-icon" aria-hidden="true">
                        <i class="fas fa-sliders-h"></i>
                    </span>
                </div>
                <div class="ap-kpi-metrics align-items-end">
                    <div class="ap-kpi-metric">
                        <span class="ap-pill ap-pill-neutral">Driver / Channel</span>
                        <span class="ap-kpi-value" style="font-size: 1.15rem;">{{ $queueConnection }} / {{ $logChannel }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop
