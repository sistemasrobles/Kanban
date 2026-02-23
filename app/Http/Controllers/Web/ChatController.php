<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ChatController extends Controller
{
    public function ask(Request $request)
    {
        $request->validate([
            'message' => 'required|string|max:1000',
            'history' => 'nullable|array|max:20',
            'history.*.role' => 'in:user,assistant',
            'history.*.content' => 'string|max:2000',
        ]);

        $apiKey = config('services.anthropic.key');

        if (empty($apiKey)) {
            return response()->json([
                'reply' => '⚠️ La clave de API no está configurada. Agrega ANTHROPIC_API_KEY en el archivo .env y reinicia Laragon.',
            ]);
        }

        try {
            $stats = $this->gatherStats();
            $systemPrompt = $this->buildSystemPrompt($stats);

            // Build messages array with history + new message
            $messages = [];
            foreach (($request->history ?? []) as $msg) {
                $messages[] = [
                    'role'    => $msg['role'],
                    'content' => (string) $msg['content'],
                ];
            }
            $messages[] = ['role' => 'user', 'content' => $request->message];

            $response = Http::withHeaders([
                'x-api-key'         => $apiKey,
                'anthropic-version' => '2023-06-01',
                'content-type'      => 'application/json',
            ])->withOptions(['verify' => false])->timeout(30)->post('https://api.anthropic.com/v1/messages', [
                'model'      => config('services.anthropic.model', 'claude-haiku-4-5-20251001'),
                'max_tokens' => 1024,
                'system'     => $systemPrompt,
                'messages'   => $messages,
            ]);

            if ($response->failed()) {
                $errorBody = $response->json('error.message', $response->body());
                return response()->json([
                    'reply' => "❌ Error de la API ({$response->status()}): {$errorBody}",
                ]);
            }

            $reply = $response->json('content.0.text', 'Sin respuesta.');

            return response()->json(['reply' => $reply]);

        } catch (\Exception $e) {
            return response()->json([
                'reply' => '❌ Error interno: ' . $e->getMessage(),
            ]);
        }
    }

    private function gatherStats(): array
    {
        $statuses  = array_keys(Task::STATUSES);
        $byStat    = Task::selectRaw('status, count(*) as total')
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

        $recentOverdue = Task::with(['zone:id,name', 'assignee:id,name'])
            ->where('status', '!=', 'done')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', today())
            ->orderBy('due_date')
            ->limit(5)
            ->get();

        return compact('byStat', 'overdue', 'byPriority', 'zones', 'workers', 'recentOverdue');
    }

    private function buildSystemPrompt(array $stats): string
    {
        $date    = now()->format('d/m/Y');
        $byStat  = $stats['byStat'];
        $total   = array_sum($byStat);
        $labels  = Task::STATUSES;
        $prioLabels = Task::PRIORITIES;

        $statusLines = '';
        foreach ($labels as $key => $label) {
            $count = $byStat[$key] ?? 0;
            $statusLines .= "  - {$label}: {$count}\n";
        }

        $priorityLines = '';
        foreach ($prioLabels as $key => $label) {
            $count = $stats['byPriority'][$key] ?? 0;
            $priorityLines .= "  - {$label}: {$count}\n";
        }

        $zoneLines = '';
        foreach ($stats['zones'] as $zone) {
            $zoneLines .= "  - {$zone->name} ({$zone->code}): {$zone->tasks_count} tareas totales"
                . " | Pendientes: {$zone->pending_count}"
                . " | En proceso: {$zone->in_progress_count}"
                . " | Completadas: {$zone->done_count}"
                . " | Vencidas: {$zone->overdue_count}\n";
        }

        $workerLines = '';
        foreach ($stats['workers'] as $w) {
            $workerLines .= "  - {$w->name}: {$w->assigned_tasks_count} asignadas"
                . " | Pendientes: {$w->pending_count}"
                . " | En proceso: {$w->in_progress_count}"
                . " | Completadas: {$w->done_count}"
                . " | Vencidas: {$w->overdue_count}\n";
        }

        $overdueLines = '';
        foreach ($stats['recentOverdue'] as $t) {
            $days     = now()->diffInDays($t->due_date);
            $zona     = $t->zone?->name ?? '—';
            $asignado = $t->assignee?->name ?? 'Sin asignar';
            $overdueLines .= "  - \"{$t->title}\" (Zona: {$zona}, Asignado: {$asignado}, Venció hace {$days} días)\n";
        }

        return <<<PROMPT
Eres un asistente analítico para el sistema de gestión de tareas **TaskFlow**. Respondes SIEMPRE en español, de forma concisa, clara y útil. Puedes usar emojis para hacer las respuestas más visuales.

📅 Fecha actual: {$date}

━━━━━━━━━━━━━━━━━━━━━━━━
📊 ESTADÍSTICAS ACTUALES
━━━━━━━━━━━━━━━━━━━━━━━━

📋 TOTAL DE TAREAS: {$total}
Por estado:
{$statusLines}
⚠️ Vencidas (no completadas): {$stats['overdue']}

🎯 Por prioridad:
{$priorityLines}

📍 POR ZONA:
{$zoneLines}
👷 POR TRABAJADOR:
{$workerLines}
🔴 TAREAS VENCIDAS MÁS URGENTES:
{$overdueLines}
━━━━━━━━━━━━━━━━━━━━━━━━

Usa estos datos para responder preguntas del administrador sobre rendimiento, productividad, cuellos de botella y recomendaciones. Si te preguntan algo que no está en los datos, indícalo claramente.
PROMPT;
    }
}
