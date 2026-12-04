<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Helpers\Helper;
use App\Models\ActivityLog;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function __construct()
    {
        $this->middleware('autologout');
    }

    public function index(): View
    {
        $data = [];
        $array = ActivityLog::with('user')->orderByDesc('created_at')->get();

        $heads = [
            'User',
            'Module',
            'Description',
            ['label' => 'Timestamp', 'width' => 20],
            ['label' => 'Actions', 'no-export' => true, 'width' => 5],
        ];

        foreach ($array as $arr) {
            $data[] = [
                e($arr->user?->name ?? 'System'),
                e((string) $arr->log_name),
                e((string) $arr->description),
                Helper::formatDate($arr->created_at),
                $this->renderActionButtons(showUrl: route('user_access.show', $arr->id)),
            ];
        }

        $config = [
            'data' => $data,
            'order' => [],
            'columns' => [null, null, null, null, null],
        ];

        return view('lapdash::logs.list', [
            'heads' => $heads,
            'config' => $config,
        ]);
    }

    public function show(string|int $id): View
    {
        $new = '';
        $old = '';
        $activity = ActivityLog::with('user')->findOrFail($id);

        $newChanges = $activity->changes['attributes'] ?? '';
        $oldChanges = $activity->changes['old'] ?? '';

        if (! empty($oldChanges) && ! empty($newChanges)) {
            if (is_array($newChanges) && is_array($oldChanges)) {
                $new = array_diff_assoc($newChanges, $oldChanges);
                $old = array_diff_assoc($oldChanges, $newChanges);
            }
        } else {
            $new = $newChanges;
            $old = '';
        }

        $target = '';
        if (! empty($activity->subject_type) && ! empty($activity->subject_id)) {
            $subject = $activity->subject_type::find($activity->subject_id);
            if ($subject) {
                $nameField = $subject->getFillable()[0] ?? 'id';
                $target = (string) ($subject->$nameField ?? '');
            }
        }

        $data = [
            'user' => $activity->user?->name ?? 'System',
            'action' => $activity->log_name,
            'description' => $activity->description,
            'target' => $target,
            'event' => $activity->event ?? '',
            'new' => $new,
            'old' => $old,
            'timestamp' => Helper::formatDate($activity->created_at),
        ];

        $timestamp = ['created_at', 'updated_at'];

        return view('lapdash::logs.show', compact('data', 'timestamp'));
    }
}
