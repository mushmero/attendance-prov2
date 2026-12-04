@extends('lapdash::page')

@section(config('adminlte.title'), 'AdminLTE')

@section('content_header')
    <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 0.75rem;">
        <div class="d-flex align-items-center" style="gap: 0.65rem;">
            <h1 class="m-0 text-dark">{{ $title }}</h1>
            <span class="ap-pill {{ $unreadCount > 0 ? 'ap-pill-warning' : 'ap-pill-success' }} tabular-nums">
                {{ $unreadCount }} Unread
            </span>
        </div>

        @if ($unreadCount > 0)
            <form action="{{ route('notifications.read_all') }}" method="post">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-primary btn-flat">
                    <i class="fas fa-check-double mr-1" aria-hidden="true"></i> Mark All as Read
                </button>
            </form>
        @endif
    </div>
@stop

@section('content')
    <div class="row">
        <div class="col-12">
            <x-adminlte-card title="Notification Center" theme="default" icon="fas fa-sm fa-bell">
                @if ($notifications->isEmpty())
                    <div class="text-center py-5">
                        <div class="mb-2 text-muted">
                            <i class="fas fa-bell-slash fa-2x" aria-hidden="true"></i>
                        </div>
                        <h6 class="font-weight-bold text-dark mb-1">No notifications yet</h6>
                        <p class="text-muted small mb-0">
                            Alerts for late arrivals, leave or regularization updates, and offline hardware terminals will appear here.
                        </p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Status</th>
                                    <th>Notification</th>
                                    <th>Received</th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($notifications as $notification)
                                    @php
                                        $payload = is_array($notification->data) ? $notification->data : [];
                                        $isUnread = $notification->read_at === null;
                                        $itemTitle = $payload['title'] ?? class_basename((string) $notification->type);
                                        $itemMessage = $payload['message'] ?? null;
                                        $reviewNotes = $payload['review_notes'] ?? null;
                                        $actionUrl = $payload['url'] ?? null;
                                        $safeActionUrl = is_string($actionUrl) && (
                                            (str_starts_with($actionUrl, '/') && ! str_starts_with($actionUrl, '//'))
                                            || preg_match('#^https?://#i', $actionUrl) === 1
                                        ) ? $actionUrl : null;
                                    @endphp
                                    <tr>
                                        <td class="text-nowrap">
                                            @if ($isUnread)
                                                <span class="ap-pill ap-pill-warning">Unread</span>
                                            @else
                                                <span class="ap-pill ap-pill-neutral">Read</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="font-weight-bold text-dark">{{ $itemTitle }}</div>
                                            @if ($itemMessage)
                                                <div class="text-muted small mt-1">{{ $itemMessage }}</div>
                                            @elseif (!empty($payload))
                                                <div class="text-muted small mt-1">{{ json_encode($payload) }}</div>
                                            @endif
                                            @if ($reviewNotes)
                                                <div class="text-muted small mt-1">
                                                    <span class="font-weight-semibold">Note:</span> {{ $reviewNotes }}
                                                </div>
                                            @endif
                                            @if ($safeActionUrl)
                                                <div class="mt-1">
                                                    <a href="{{ $safeActionUrl }}" class="small font-weight-semibold">
                                                        View Details <i class="fas fa-arrow-right fa-xs ml-1" aria-hidden="true"></i>
                                                    </a>
                                                </div>
                                            @endif
                                        </td>
                                        <td class="tabular-nums text-nowrap">
                                            <div>{{ $notification->created_at?->format('Y-m-d H:i') ?? '-' }}</div>
                                            @if ($notification->created_at)
                                                <div class="text-muted small">{{ $notification->created_at->diffForHumans() }}</div>
                                            @endif
                                        </td>
                                        <td class="text-right text-nowrap">
                                            @if ($isUnread)
                                                <form action="{{ route('notifications.read', $notification->id) }}" method="post" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-xs btn-outline-primary btn-flat">
                                                        <i class="fas fa-check mr-1" aria-hidden="true"></i> Mark Read
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-muted small tabular-nums">
                                                    {{ $notification->read_at?->format('Y-m-d H:i') ?? 'Read' }}
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($notifications->hasPages())
                        <div class="mt-3 d-flex justify-content-end">
                            {{ $notifications->links() }}
                        </div>
                    @endif
                @endif
            </x-adminlte-card>
        </div>
    </div>
@stop
