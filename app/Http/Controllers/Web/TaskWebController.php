<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\TaskProgress;
use App\Models\TaskAttachment;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TaskWebController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Task::with(['zone:id,name,code', 'assignee:id,name'])
            ->withCount('progress', 'attachments');

        if ($user->isWorker()) {
            $query->where('assigned_to', $user->id);
        } elseif ($user->isSupervisor()) {
            $query->where('zone_id', $user->zone_id);
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                  ->orWhere('description', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('zone_id')) {
            $query->where('zone_id', $request->zone_id);
        }

        $tasks = $query->orderBy('created_at', 'desc')->paginate(20);
        $zones = Zone::where('active', true)->orderBy('name')->get();

        return view('tasks.index', compact('tasks', 'zones'));
    }

    public function kanban(Request $request)
    {
        $user = $request->user();
        $query = Task::with(['zone:id,name,code', 'assignee:id,name'])
            ->withCount('progress', 'attachments');

        if ($user->isWorker()) {
            $query->where('assigned_to', $user->id);
        } elseif ($user->isSupervisor()) {
            $query->where('zone_id', $user->zone_id);
        }

        if ($request->filled('zone_id')) {
            $query->where('zone_id', $request->zone_id);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        $tasks = $query->orderBy('priority', 'desc')->get();
        $kanban = [];

        foreach (Task::STATUSES as $key => $label) {
            $kanban[$key] = [
                'label' => $label,
                'tasks' => $tasks->where('status', $key)->values(),
            ];
        }

        $zones = Zone::where('active', true)->orderBy('name')->get();

        return view('tasks.kanban', compact('kanban', 'zones'));
    }

    public function create(Request $request)
    {
        $user = $request->user();

        // Workers solo ven su propia zona y no pueden asignar a otros
        if ($user->isWorker()) {
            $zones = Zone::where('id', $user->zone_id)->get();
            $users = collect([$user]);
        } else {
            $zones = Zone::where('active', true)->orderBy('name')->get();
            $users = User::where('active', true)->orderBy('name')->get();
        }

        return view('tasks.create', compact('zones', 'users'));
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'status'      => 'in:' . implode(',', array_keys(Task::STATUSES)),
            'priority'    => 'in:' . implode(',', array_keys(Task::PRIORITIES)),
            'zone_id'     => 'required|exists:zones,id',
            'assigned_to' => 'nullable|exists:users,id',
            'due_date'    => 'nullable|date',
            'notes'       => 'nullable|string',
        ]);

        $data = $request->only(['title', 'description', 'status', 'priority', 'zone_id', 'assigned_to', 'due_date', 'notes']);
        $data['created_by'] = $user->id;

        // Workers: forzar su propia zona y asignarse a sí mismos
        if ($user->isWorker()) {
            $data['zone_id']     = $user->zone_id;
            $data['assigned_to'] = $user->id;
        }

        $task = Task::create($data);

        return redirect()->route('tasks.show', $task)
            ->with('success', 'Tarea creada correctamente.');
    }

    public function show(Request $request, Task $task)
    {
        $user = $request->user();

        if ($user->isWorker() && $task->assigned_to !== $user->id) {
            abort(403, 'No autorizado.');
        }

        $task->load([
            'zone', 'assignee', 'creator',
            'progress' => fn($q) => $q->orderBy('work_date', 'desc'),
            'progress.user:id,name',
            'progress.attachments.uploader:id,name',
            'attachments' => fn($q) => $q->whereNull('task_progress_id')->orderBy('created_at', 'desc'),
            'attachments.uploader:id,name',
        ]);

        return view('tasks.show', compact('task'));
    }

    public function edit(Task $task)
    {
        $zones = Zone::where('active', true)->orderBy('name')->get();
        $users = User::where('active', true)->orderBy('name')->get();

        return view('tasks.edit', compact('task', 'zones', 'users'));
    }

    public function update(Request $request, Task $task)
    {
        $user = $request->user();

        if ($user->isWorker()) {
            $request->validate([
                'status'           => 'in:' . implode(',', array_keys(Task::STATUSES)),
                'progress_percent' => 'integer|min:0|max:100',
            ]);
            $task->update($request->only(['status', 'progress_percent']));
        } else {
            $request->validate([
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
            $task->update($request->all());
        }

        return redirect()->route('tasks.show', $task)
            ->with('success', 'Tarea actualizada correctamente.');
    }

    public function destroy(Task $task)
    {
        $task->delete();
        return redirect()->route('tasks.index')
            ->with('success', 'Tarea eliminada correctamente.');
    }

    public function updateStatus(Request $request, Task $task)
    {
        $request->validate([
            'status' => 'required|in:' . implode(',', array_keys(Task::STATUSES)),
        ]);

        $user = $request->user();

        if ($user->isWorker() && $task->assigned_to !== $user->id) {
            return response()->json(['error' => 'No autorizado.'], 403);
        }

        $task->update(['status' => $request->status]);

        return response()->json(['success' => true]);
    }

    // Progress
    public function storeProgress(Request $request, Task $task)
    {
        $request->validate([
            'description'      => 'required|string',
            'percent_complete' => 'required|integer|min:0|max:100',
            'work_date'        => 'required|date',
            'hours_worked'     => 'nullable|integer|min:0|max:24',
        ]);

        $progress = TaskProgress::create([
            'task_id'          => $task->id,
            'user_id'          => $request->user()->id,
            'description'      => $request->description,
            'percent_complete' => $request->percent_complete,
            'work_date'        => $request->work_date,
            'hours_worked'     => $request->hours_worked,
        ]);

        $task->update(['progress_percent' => $request->percent_complete]);

        // Handle file uploads
        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {
                $storedName = Str::uuid() . '.' . $file->getClientOriginalExtension();
                $path = $file->storeAs('attachments/tasks/' . $task->id, $storedName, 'public');

                $mimeType = $file->getMimeType();
                $fileType = str_starts_with($mimeType, 'image/') ? 'image'
                    : (str_starts_with($mimeType, 'video/') ? 'video'
                    : (in_array($mimeType, ['application/pdf', 'application/msword',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'application/vnd.ms-excel',
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'text/plain']) ? 'document' : 'other'));

                TaskAttachment::create([
                    'task_id'          => $task->id,
                    'task_progress_id' => $progress->id,
                    'uploaded_by'      => $request->user()->id,
                    'original_name'    => $file->getClientOriginalName(),
                    'stored_name'      => $storedName,
                    'file_path'        => $path,
                    'mime_type'        => $mimeType,
                    'file_size'        => $file->getSize(),
                    'file_type'        => $fileType,
                ]);
            }
        }

        return redirect()->route('tasks.show', $task)
            ->with('success', 'Avance registrado correctamente.');
    }

    public function updateProgress(Request $request, Task $task, TaskProgress $progress)
    {
        $user = $request->user();

        if ($progress->user_id !== $user->id && !$user->isAdmin() && !$user->isSupervisor()) {
            abort(403, 'No autorizado.');
        }

        $request->validate([
            'description'      => 'required|string',
            'percent_complete' => 'required|integer|min:0|max:100',
            'work_date'        => 'required|date',
            'hours_worked'     => 'nullable|integer|min:0|max:24',
        ]);

        $progress->update([
            'description'      => $request->description,
            'percent_complete' => $request->percent_complete,
            'work_date'        => $request->work_date,
            'hours_worked'     => $request->hours_worked,
        ]);

        // Update task progress_percent to the latest progress entry
        $latest = $task->progress()->orderBy('work_date', 'desc')->orderBy('id', 'desc')->first();
        if ($latest) {
            $task->update(['progress_percent' => $latest->percent_complete]);
        }

        return redirect()->route('tasks.show', $task)
            ->with('success', 'Avance actualizado correctamente.');
    }

    public function destroyProgress(Request $request, Task $task, TaskProgress $progress)
    {
        $user = $request->user();

        if ($progress->user_id !== $user->id && !$user->isAdmin() && !$user->isSupervisor()) {
            abort(403, 'No autorizado.');
        }

        // Delete associated attachment files from storage
        foreach ($progress->attachments as $att) {
            Storage::disk('public')->delete($att->file_path);
            $att->delete();
        }

        $progress->delete();

        // Update task progress_percent to latest remaining entry
        $latest = $task->progress()->orderBy('work_date', 'desc')->orderBy('id', 'desc')->first();
        $task->update(['progress_percent' => $latest?->percent_complete ?? 0]);

        return redirect()->route('tasks.show', $task)
            ->with('success', 'Avance eliminado correctamente.');
    }

    public function uploadAttachment(Request $request, Task $task)
    {
        $request->validate([
            'file' => 'required|file|max:20480',
        ]);

        $file = $request->file('file');
        $storedName = Str::uuid() . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs('attachments/tasks/' . $task->id, $storedName, 'public');

        $mimeType = $file->getMimeType();
        $fileType = str_starts_with($mimeType, 'image/') ? 'image'
            : (str_starts_with($mimeType, 'video/') ? 'video'
            : (in_array($mimeType, ['application/pdf', 'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.ms-excel',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'text/plain']) ? 'document' : 'other'));

        TaskAttachment::create([
            'task_id'       => $task->id,
            'uploaded_by'   => $request->user()->id,
            'original_name' => $file->getClientOriginalName(),
            'stored_name'   => $storedName,
            'file_path'     => $path,
            'mime_type'     => $mimeType,
            'file_size'     => $file->getSize(),
            'file_type'     => $fileType,
        ]);

        return redirect()->route('tasks.show', $task)
            ->with('success', 'Archivo adjuntado correctamente.');
    }

    public function downloadAttachment(Task $task, TaskAttachment $attachment)
    {
        if (!Storage::disk('public')->exists($attachment->file_path)) {
            abort(404, 'Archivo no encontrado.');
        }

        return Storage::disk('public')->download($attachment->file_path, $attachment->original_name);
    }

    public function deleteAttachment(Request $request, Task $task, TaskAttachment $attachment)
    {
        if ($attachment->uploaded_by !== $request->user()->id && !$request->user()->isAdmin()) {
            abort(403, 'No autorizado.');
        }

        Storage::disk('public')->delete($attachment->file_path);
        $attachment->delete();

        return redirect()->route('tasks.show', $task)
            ->with('success', 'Archivo eliminado correctamente.');
    }
}
