<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Task::query();

        if ($user->isWorker()) {
            $query->where('assigned_to', $user->id);
        } elseif ($user->isSupervisor()) {
            $query->where('zone_id', $user->zone_id);
        }

        $stats = [
            'total'       => (clone $query)->count(),
            'pending'     => (clone $query)->where('status', 'pending')->count(),
            'in_progress' => (clone $query)->where('status', 'in_progress')->count(),
            'review'      => (clone $query)->where('status', 'review')->count(),
            'done'        => (clone $query)->where('status', 'done')->count(),
            'overdue'     => (clone $query)->where('due_date', '<', now())
                ->whereNotIn('status', ['done', 'cancelled'])->count(),
        ];

        $recentTasks = (clone $query)
            ->with(['zone:id,name,code', 'assignee:id,name'])
            ->orderBy('updated_at', 'desc')
            ->limit(8)
            ->get();

        return view('dashboard', compact('stats', 'recentTasks'));
    }
}
