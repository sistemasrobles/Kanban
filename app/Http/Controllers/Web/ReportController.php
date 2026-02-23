<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\Zone;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;

class ReportController extends Controller
{
    public function pdf()
    {
        $stats = $this->gatherStats();
        $date  = now()->format('d/m/Y H:i');

        $pdf = Pdf::loadView('reports.pdf', compact('stats', 'date'))
            ->setPaper('a4', 'portrait');

        return $pdf->download('reporte-tareas-' . now()->format('Y-m-d') . '.pdf');
    }

    public function csv()
    {
        $tasks = Task::with(['zone:id,name,code', 'assignee:id,name', 'creator:id,name'])
            ->orderBy('created_at', 'desc')
            ->get();

        $filename = 'tareas-' . now()->format('Y-m-d') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($tasks) {
            $file = fopen('php://output', 'w');
            // UTF-8 BOM so Excel opens it correctly
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($file, [
                'ID', 'Título', 'Estado', 'Prioridad', 'Zona',
                'Asignado a', 'Creado por', 'Fecha vencimiento',
                'Progreso %', 'Notas', 'Creado el',
            ], ';');

            foreach ($tasks as $task) {
                $dueDate  = $task->due_date?->format('d/m/Y') ?? '—';
                $assignee = $task->assignee?->name ?? 'Sin asignar';
                $creator  = $task->creator?->name ?? '—';
                $zone     = $task->zone?->name ?? '—';

                fputcsv($file, [
                    $task->id,
                    $task->title,
                    Task::STATUSES[$task->status]     ?? $task->status,
                    Task::PRIORITIES[$task->priority] ?? $task->priority,
                    $zone,
                    $assignee,
                    $creator,
                    $dueDate,
                    $task->progress_percent ?? 0,
                    $task->notes ?? '',
                    $task->created_at->format('d/m/Y H:i'),
                ], ';');
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function gatherStats(): array
    {
        $byStat = Task::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $overdue = Task::where('status', '!=', 'done')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', today())
            ->count();

        $byPriority = Task::selectRaw('priority, count(*) as total')
            ->groupBy('priority')
            ->pluck('total', 'priority')
            ->toArray();

        $zones = Zone::withCount([
            'tasks',
            'tasks as pending_count'     => fn($q) => $q->where('status', 'pending'),
            'tasks as in_progress_count' => fn($q) => $q->where('status', 'in_progress'),
            'tasks as done_count'        => fn($q) => $q->where('status', 'done'),
            'tasks as overdue_count'     => fn($q) => $q->where('status', '!=', 'done')
                                                        ->whereNotNull('due_date')
                                                        ->whereDate('due_date', '<', today()),
        ])->orderByDesc('tasks_count')->get();

        $workers = User::role('worker')
            ->withCount([
                'assignedTasks',
                'assignedTasks as pending_count'     => fn($q) => $q->where('status', 'pending'),
                'assignedTasks as in_progress_count' => fn($q) => $q->where('status', 'in_progress'),
                'assignedTasks as done_count'        => fn($q) => $q->where('status', 'done'),
                'assignedTasks as overdue_count'     => fn($q) => $q->where('status', '!=', 'done')
                                                                    ->whereNotNull('due_date')
                                                                    ->whereDate('due_date', '<', today()),
            ])
            ->orderByDesc('assigned_tasks_count')
            ->get();

        $allOverdue = Task::with(['zone:id,name', 'assignee:id,name'])
            ->where('status', '!=', 'done')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', today())
            ->orderBy('due_date')
            ->get();

        return compact('byStat', 'overdue', 'byPriority', 'zones', 'workers', 'allOverdue');
    }
}
