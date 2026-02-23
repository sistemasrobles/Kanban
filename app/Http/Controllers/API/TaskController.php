<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\Zone;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $user  = $request->user();
        $query = Task::with(['zone:id,name,code', 'assignee:id,name', 'creator:id,name'])
                     ->withCount('attachments');

        // Role-based filtering
        if ($user->isWorker()) {
            $query->where('assigned_to', $user->id);
        } elseif ($user->isSupervisor()) {
            $query->where('zone_id', $user->zone_id);
        }

        // Filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }
        if ($request->filled('zone_id') && ! $user->isWorker()) {
            $query->where('zone_id', $request->zone_id);
        }
        if ($request->filled('assigned_to')) {
            $query->where('assigned_to', $request->assigned_to);
        }
        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        // Kanban mode — return grouped by status
        if ($request->boolean('kanban')) {
            $tasks = $query->orderBy('priority', 'desc')->get();
            $grouped = [];
            foreach (array_keys(Task::STATUSES) as $status) {
                $grouped[$status] = $tasks->where('status', $status)->values();
            }
            return response()->json($grouped);
        }

        $tasks = $query->latest()->paginate($request->integer('per_page', 20));

        return response()->json($tasks);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'            => 'required|string|max:255',
            'description'      => 'nullable|string',
            'status'           => 'in:' . implode(',', array_keys(Task::STATUSES)),
            'priority'         => 'in:' . implode(',', array_keys(Task::PRIORITIES)),
            'zone_id'          => 'required|exists:zones,id',
            'assigned_to'      => 'nullable|exists:users,id',
            'due_date'         => 'nullable|date',
            'progress_percent' => 'integer|min:0|max:100',
            'notes'            => 'nullable|string',
        ]);

        $data['created_by'] = $request->user()->id;
        $task = Task::create($data);

        return response()->json($task->load('zone', 'assignee', 'creator'), 201);
    }

    public function show(Task $task)
    {
        return response()->json(
            $task->load(['zone', 'assignee', 'creator', 'progress.user', 'attachments'])
        );
    }

    public function update(Request $request, Task $task)
    {
        $user = $request->user();

        // Workers can only update progress_percent and status
        if ($user->isWorker() && $task->assigned_to !== $user->id) {
            return response()->json(['message' => 'No autorizado.'], 403);
        }

        $data = $request->validate([
            'title'            => 'sometimes|string|max:255',
            'description'      => 'nullable|string',
            'status'           => 'sometimes|in:' . implode(',', array_keys(Task::STATUSES)),
            'priority'         => 'sometimes|in:' . implode(',', array_keys(Task::PRIORITIES)),
            'zone_id'          => 'sometimes|exists:zones,id',
            'assigned_to'      => 'nullable|exists:users,id',
            'due_date'         => 'nullable|date',
            'progress_percent' => 'sometimes|integer|min:0|max:100',
            'notes'            => 'nullable|string',
        ]);

        if ($user->isWorker()) {
            $data = array_intersect_key($data, array_flip(['status', 'progress_percent']));
        }

        $task->update($data);

        return response()->json($task->fresh()->load('zone', 'assignee', 'creator'));
    }

    public function destroy(Task $task)
    {
        $task->delete();

        return response()->json(['message' => 'Tarea eliminada.']);
    }

    public function dashboard(Request $request)
    {
        $user  = $request->user();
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
            'overdue'     => (clone $query)->where('status', '!=', 'done')
                                           ->whereNotNull('due_date')
                                           ->whereDate('due_date', '<', today())
                                           ->count(),
        ];

        $recentTasks = (clone $query)->with(['zone:id,name', 'assignee:id,name'])
                                     ->latest()
                                     ->limit(10)
                                     ->get();

        return response()->json(compact('stats', 'recentTasks'));
    }
}
