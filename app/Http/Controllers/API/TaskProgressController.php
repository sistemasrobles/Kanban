<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\TaskProgress;
use Illuminate\Http\Request;

class TaskProgressController extends Controller
{
    public function index(Task $task)
    {
        $progress = $task->progress()
                         ->with('user:id,name', 'attachments')
                         ->orderByDesc('work_date')
                         ->get();

        return response()->json($progress);
    }

    public function store(Request $request, Task $task)
    {
        $user = $request->user();

        // Workers can only add progress to their own tasks
        if ($user->isWorker() && $task->assigned_to !== $user->id) {
            return response()->json(['message' => 'No autorizado.'], 403);
        }

        $data = $request->validate([
            'description'      => 'required|string',
            'percent_complete' => 'required|integer|min:0|max:100',
            'work_date'        => 'required|date',
            'hours_worked'     => 'nullable|numeric|min:0|max:24',
        ]);

        $data['task_id'] = $task->id;
        $data['user_id'] = $user->id;

        $progress = TaskProgress::create($data);

        // Optionally update task progress_percent
        $task->update(['progress_percent' => $data['percent_complete']]);

        return response()->json($progress->load('user:id,name'), 201);
    }

    public function show(Task $task, TaskProgress $progress)
    {
        abort_if($progress->task_id !== $task->id, 404);

        return response()->json($progress->load('user:id,name', 'attachments'));
    }

    public function update(Request $request, Task $task, TaskProgress $progress)
    {
        abort_if($progress->task_id !== $task->id, 404);

        $user = $request->user();

        if ($user->isWorker() && $progress->user_id !== $user->id) {
            return response()->json(['message' => 'No autorizado.'], 403);
        }

        $data = $request->validate([
            'description'      => 'sometimes|string',
            'percent_complete' => 'sometimes|integer|min:0|max:100',
            'work_date'        => 'sometimes|date',
            'hours_worked'     => 'nullable|numeric|min:0|max:24',
        ]);

        $progress->update($data);

        return response()->json($progress->fresh()->load('user:id,name'));
    }

    public function destroy(Request $request, Task $task, TaskProgress $progress)
    {
        abort_if($progress->task_id !== $task->id, 404);

        $user = $request->user();

        if ($user->isWorker() && $progress->user_id !== $user->id) {
            return response()->json(['message' => 'No autorizado.'], 403);
        }

        $progress->delete();

        return response()->json(['message' => 'Progreso eliminado.']);
    }
}
