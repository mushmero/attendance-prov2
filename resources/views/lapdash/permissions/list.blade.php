@extends('lapdash::page')

@section(config('adminlte.title'), 'AdminLTE')

@section('content_header')
    <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 0.75rem;">
        <div>
            <h1 class="m-0 text-dark">Permissions Management</h1>
            <p class="text-muted small mb-0 mt-1">Manage route permissions by module and sync newly added routes into the database.</p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem;">
            <form method="POST" action="{{ route('permissions.sync') }}" class="d-inline-block">
                @csrf
                <button type="submit" class="btn btn-sm btn-primary">
                    <i class="fas fa-sync-alt mr-1" aria-hidden="true"></i>
                    Sync Route Permissions
                    @if (($kpis['missing_count'] ?? 0) > 0)
                        <span class="badge badge-light ml-1 tabular-nums">{{ $kpis['missing_count'] }}</span>
                    @endif
                </button>
            </form>
            <a href="{{ route('permissions.create') }}" class="btn btn-sm btn-success">
                <i class="fas fa-plus mr-1" aria-hidden="true"></i>
                {{ __('adminlte::adminlte.add_new') }}
            </a>
        </div>
    </div>
@stop

@section('content')
    @include('flash::message')

    {{-- KPI Summary Strip --}}
    <div class="row mb-3">
        <div class="col-12 col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="ap-kpi-card">
                <div class="ap-kpi-label">Registered Permissions</div>
                <div class="ap-kpi-value tabular-nums">{{ $kpis['total_permissions'] ?? 0 }}</div>
                <span class="ap-pill ap-pill-primary">Active in DB</span>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="ap-kpi-card">
                <div class="ap-kpi-label">Module Groups</div>
                <div class="ap-kpi-value tabular-nums">{{ $kpis['module_count'] ?? 0 }}</div>
                <span class="ap-pill ap-pill-neutral">Organized</span>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3 mb-3 mb-sm-0">
            <div class="ap-kpi-card">
                <div class="ap-kpi-label">Unsynced Routes</div>
                <div class="ap-kpi-value tabular-nums">{{ $kpis['missing_count'] ?? 0 }}</div>
                @if (($kpis['missing_count'] ?? 0) > 0)
                    <span class="ap-pill ap-pill-warning">Needs Sync</span>
                @else
                    <span class="ap-pill ap-pill-success">All Synced</span>
                @endif
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="ap-kpi-card">
                <div class="ap-kpi-label">System Roles</div>
                <div class="ap-kpi-value tabular-nums">{{ $kpis['roles_count'] ?? 0 }}</div>
                <a href="{{ route('roles') }}" class="small font-weight-semibold">Manage Roles →</a>
            </div>
        </div>
    </div>

    {{-- Unsynced Route Permissions Alert --}}
    @if (! empty($missingRoutes))
        <div class="card mb-3">
            <div class="card-body d-flex align-items-start justify-content-between flex-wrap" style="gap: 1rem;">
                <div>
                    <div class="font-weight-bold text-dark mb-1">
                        <i class="fas fa-exclamation-triangle text-warning mr-1" aria-hidden="true"></i>
                        {{ count($missingRoutes) }} Route Permission(s) Not Yet Registered
                    </div>
                    <p class="text-muted small mb-2">
                        These routes are protected by <code>permission</code> middleware but do not have a row in the <code>permissions</code> table yet.
                    </p>
                    <div class="d-flex flex-wrap" style="gap: 0.35rem;">
                        @foreach (array_slice($missingRoutes, 0, 18) as $missing)
                            <span class="ap-pill ap-pill-warning tabular-nums">{{ $missing }}</span>
                        @endforeach
                        @if (count($missingRoutes) > 18)
                            <span class="ap-pill ap-pill-neutral tabular-nums">+{{ count($missingRoutes) - 18 }} more</span>
                        @endif
                    </div>
                </div>
                <form method="POST" action="{{ route('permissions.sync') }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-primary text-nowrap">
                        <i class="fas fa-sync-alt mr-1" aria-hidden="true"></i> Sync All Missing
                    </button>
                </form>
            </div>
        </div>
    @endif

    {{-- Tabbed View: Grouped by Module | Table View --}}
    <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between flex-wrap" style="gap: 0.75rem;">
            <ul class="nav nav-pills" id="permissionsViewTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <a class="nav-link active" id="grouped-tab" data-toggle="pill" href="#grouped-pane" role="tab" aria-controls="grouped-pane" aria-selected="true">
                        <i class="fas fa-th-large mr-1" aria-hidden="true"></i> Grouped by Module
                    </a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link" id="table-tab" data-toggle="pill" href="#table-pane" role="tab" aria-controls="table-pane" aria-selected="false">
                        <i class="fas fa-table mr-1" aria-hidden="true"></i> Table View
                    </a>
                </li>
            </ul>
        </div>
        <div class="card-body">
            <div class="tab-content" id="permissionsViewTabContent">
                {{-- Tab 1: Grouped by Module --}}
                <div class="tab-pane fade show active" id="grouped-pane" role="tabpanel" aria-labelledby="grouped-tab">
                    @if (empty($groupedPermissions))
                        <div class="text-center text-muted py-4">
                            No permissions registered yet. Click <strong>Sync Route Permissions</strong> above to generate them from routes.
                        </div>
                    @else
                        <div class="row">
                            @foreach ($groupedPermissions as $moduleKey => $group)
                                <div class="col-12 col-md-6 col-xl-4 mb-3">
                                    <div class="ap-role-module-card h-100">
                                        <div class="ap-role-module-header">
                                            <div>
                                                <h3 class="ap-role-module-title">{{ $group['label'] }}</h3>
                                                <div class="small text-muted tabular-nums">{{ $moduleKey }}</div>
                                            </div>
                                            <span class="ap-pill ap-pill-neutral tabular-nums">{{ count($group['items']) }}</span>
                                        </div>
                                        <div class="ap-role-module-body d-block">
                                            @foreach ($group['items'] as $item)
                                                <div class="d-flex align-items-center justify-content-between py-1 border-bottom">
                                                    <div class="pr-2" style="min-width: 0;">
                                                        <div class="small font-weight-semibold text-dark text-truncate">{{ $item['action_label'] }}</div>
                                                        <div class="text-muted tabular-nums text-truncate" style="font-size: 0.72rem;">{{ $item['name'] }}</div>
                                                    </div>
                                                    <div class="d-flex align-items-center flex-shrink-0" style="gap: 0.25rem;">
                                                        <span class="ap-pill {{ $item['roles_count'] > 0 ? 'ap-pill-success' : 'ap-pill-neutral' }} tabular-nums" title="Assigned to {{ $item['roles_count'] }} role(s)">
                                                            {{ $item['roles_count'] }}r
                                                        </span>
                                                        <a href="{{ route('permissions.show', $item['id']) }}" class="btn btn-xs btn-default" title="View">
                                                            <i class="fas fa-eye text-teal"></i>
                                                        </a>
                                                        <a href="{{ route('permissions.edit', $item['id']) }}" class="btn btn-xs btn-default" title="Edit">
                                                            <i class="fas fa-pen text-primary"></i>
                                                        </a>
                                                        <form method="POST" action="{{ route('permissions.delete', $item['id']) }}" class="d-inline js-confirm-action" data-confirm="Delete permission {{ $item['name'] }}?">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-xs btn-default" title="Delete">
                                                                <i class="fas fa-trash text-danger"></i>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Tab 2: Table View --}}
                <div class="tab-pane fade" id="table-pane" role="tabpanel" aria-labelledby="table-tab">
                    <x-adminlte-datatable id="table1" :heads="$heads" :config="$config" striped hoverable compressed />
                </div>
            </div>
        </div>
    </div>
@stop
