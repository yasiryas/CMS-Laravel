<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Inertia\Inertia;
use Inertia\Response;

class ActivityLogController extends Controller
{
    public function index(): Response
    {
        abort_unless(request()->user()?->can('settings.manage'), 403);

        return Inertia::render('admin/activity-logs/index', [
            'logs' => ActivityLog::query()
                ->with('user:id,name,email')
                ->latest()
                ->paginate(30)
                ->through(fn (ActivityLog $log): array => [
                    'id' => $log->id,
                    'action' => $log->action,
                    'description' => $log->description,
                    'subject_type' => $log->subject_type ? class_basename($log->subject_type) : null,
                    'subject_id' => $log->subject_id,
                    'user' => $log->user ? ['name' => $log->user->name, 'email' => $log->user->email] : null,
                    'ip_address' => $log->ip_address,
                    'created_at' => $log->created_at?->toDateTimeString(),
                ]),
        ]);
    }
}
