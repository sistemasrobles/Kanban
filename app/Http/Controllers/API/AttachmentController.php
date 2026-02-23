<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskProgress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AttachmentController extends Controller
{
    public function index(Task $task)
    {
        return response()->json($task->attachments()->with('uploader:id,name')->get());
    }

    public function upload(Request $request, Task $task)
    {
        $request->validate([
            'file'               => 'required|file|max:20480',
            'task_progress_id'   => 'nullable|exists:task_progress,id',
        ]);

        $user = $request->user();
        $file = $request->file('file');

        $mime       = $file->getMimeType();
        $fileType   = $this->detectFileType($mime);
        $storedName = Str::uuid() . '.' . $file->getClientOriginalExtension();
        $path       = $file->storeAs('attachments/' . $task->id, $storedName, 'public');

        $attachment = TaskAttachment::create([
            'task_id'          => $task->id,
            'task_progress_id' => $request->task_progress_id,
            'uploaded_by'      => $user->id,
            'original_name'    => $file->getClientOriginalName(),
            'stored_name'      => $storedName,
            'file_path'        => $path,
            'mime_type'        => $mime,
            'file_size'        => $file->getSize(),
            'file_type'        => $fileType,
        ]);

        return response()->json($attachment, 201);
    }

    public function download(Task $task, TaskAttachment $attachment)
    {
        abort_if($attachment->task_id !== $task->id, 404);

        if (! Storage::disk('public')->exists($attachment->file_path)) {
            return response()->json(['message' => 'Archivo no encontrado.'], 404);
        }

        return Storage::disk('public')->download($attachment->file_path, $attachment->original_name);
    }

    public function destroy(Request $request, Task $task, TaskAttachment $attachment)
    {
        abort_if($attachment->task_id !== $task->id, 404);

        $user = $request->user();

        if ($user->isWorker() && $attachment->uploaded_by !== $user->id) {
            return response()->json(['message' => 'No autorizado.'], 403);
        }

        Storage::disk('public')->delete($attachment->file_path);
        $attachment->delete();

        return response()->json(['message' => 'Adjunto eliminado.']);
    }

    private function detectFileType(string $mime): string
    {
        if (str_starts_with($mime, 'image/')) {
            return 'image';
        }
        if (str_starts_with($mime, 'video/')) {
            return 'video';
        }
        $documentMimes = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'text/plain',
            'text/csv',
        ];
        if (in_array($mime, $documentMimes)) {
            return 'document';
        }
        return 'other';
    }
}
