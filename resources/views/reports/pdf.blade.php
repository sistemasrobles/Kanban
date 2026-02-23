<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #1f2937; background: #fff; }

        .header { background: linear-gradient(135deg, #1e40af, #4f46e5); color: white; padding: 24px 32px; }
        .header h1 { font-size: 22px; font-weight: bold; letter-spacing: 0.5px; }
        .header p  { font-size: 11px; opacity: 0.8; margin-top: 4px; }

        .content { padding: 24px 32px; }

        /* Summary cards */
        .cards { display: flex; gap: 12px; margin-bottom: 24px; }
        .card { flex: 1; border: 1px solid #e5e7eb; border-radius: 8px; padding: 14px; text-align: center; }
        .card .num  { font-size: 24px; font-weight: bold; }
        .card .lbl  { font-size: 10px; color: #6b7280; margin-top: 2px; }
        .card.blue  { border-color: #bfdbfe; background: #eff6ff; }
        .card.blue .num  { color: #1d4ed8; }
        .card.green { border-color: #bbf7d0; background: #f0fdf4; }
        .card.green .num { color: #15803d; }
        .card.red   { border-color: #fecaca; background: #fef2f2; }
        .card.red .num   { color: #dc2626; }
        .card.yellow{ border-color: #fde68a; background: #fffbeb; }
        .card.yellow .num{ color: #d97706; }

        /* Section title */
        .section-title {
            font-size: 12px; font-weight: bold; color: #1e40af;
            border-bottom: 2px solid #1e40af; padding-bottom: 4px;
            margin-bottom: 12px; margin-top: 20px; text-transform: uppercase; letter-spacing: 0.5px;
        }

        /* Tables */
        table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        th { background: #1e40af; color: white; text-align: left; padding: 7px 10px; font-size: 10px; }
        td { padding: 6px 10px; border-bottom: 1px solid #f3f4f6; font-size: 10px; }
        tr:nth-child(even) td { background: #f9fafb; }
        tr:last-child td { border-bottom: none; }

        /* Status / priority badges */
        .badge { display: inline-block; padding: 2px 8px; border-radius: 20px; font-size: 9px; font-weight: bold; }
        .badge-pending     { background: #fef3c7; color: #92400e; }
        .badge-in_progress { background: #dbeafe; color: #1e40af; }
        .badge-review      { background: #ede9fe; color: #5b21b6; }
        .badge-done        { background: #d1fae5; color: #065f46; }
        .badge-cancelled   { background: #f3f4f6; color: #6b7280; }
        .badge-low         { background: #f0fdf4; color: #15803d; }
        .badge-medium      { background: #fef9c3; color: #a16207; }
        .badge-high        { background: #fff7ed; color: #c2410c; }
        .badge-urgent      { background: #fef2f2; color: #dc2626; }

        /* Two-column layout */
        .two-col { display: flex; gap: 16px; }
        .col     { flex: 1; }

        /* Bar chart */
        .bar-row { margin-bottom: 6px; }
        .bar-label { font-size: 10px; margin-bottom: 2px; display: flex; justify-content: space-between; }
        .bar-track { background: #e5e7eb; border-radius: 4px; height: 8px; }
        .bar-fill  { background: #1e40af; border-radius: 4px; height: 8px; }

        /* Footer */
        .footer { margin-top: 28px; border-top: 1px solid #e5e7eb; padding-top: 10px;
                  font-size: 9px; color: #9ca3af; text-align: center; }
    </style>
</head>
<body>

{{-- HEADER --}}
<div class="header">
    <h1>&#128202; Reporte de Tareas — TaskFlow</h1>
    <p>Generado el {{ $date }}</p>
</div>

<div class="content">

    {{-- SUMMARY CARDS --}}
    @php
        $total     = array_sum($stats['byStat']);
        $done      = $stats['byStat']['done']        ?? 0;
        $pending   = $stats['byStat']['pending']     ?? 0;
        $progress  = $stats['byStat']['in_progress'] ?? 0;
        $overdue   = $stats['overdue'];
        $pctDone   = $total > 0 ? round($done / $total * 100) : 0;
    @endphp

    <div class="cards">
        <div class="card blue">
            <div class="num">{{ $total }}</div>
            <div class="lbl">Total Tareas</div>
        </div>
        <div class="card green">
            <div class="num">{{ $done }}</div>
            <div class="lbl">Completadas ({{ $pctDone }}%)</div>
        </div>
        <div class="card yellow">
            <div class="num">{{ $progress }}</div>
            <div class="lbl">En Progreso</div>
        </div>
        <div class="card red">
            <div class="num">{{ $overdue }}</div>
            <div class="lbl">Vencidas</div>
        </div>
    </div>

    <div class="two-col">
        {{-- STATUS BREAKDOWN --}}
        <div class="col">
            <div class="section-title">Por Estado</div>
            @foreach(\App\Models\Task::STATUSES as $key => $label)
                @php $count = $stats['byStat'][$key] ?? 0; $pct = $total > 0 ? round($count / $total * 100) : 0; @endphp
                <div class="bar-row">
                    <div class="bar-label"><span>{{ $label }}</span><span>{{ $count }} ({{ $pct }}%)</span></div>
                    <div class="bar-track"><div class="bar-fill" style="width: {{ $pct }}%;"></div></div>
                </div>
            @endforeach
        </div>

        {{-- PRIORITY BREAKDOWN --}}
        <div class="col">
            <div class="section-title">Por Prioridad</div>
            @foreach(\App\Models\Task::PRIORITIES as $key => $label)
                @php $count = $stats['byPriority'][$key] ?? 0; $pct = $total > 0 ? round($count / $total * 100) : 0; @endphp
                <div class="bar-row">
                    <div class="bar-label"><span>{{ $label }}</span><span>{{ $count }} ({{ $pct }}%)</span></div>
                    <div class="bar-track"><div class="bar-fill" style="width: {{ $pct }}%;"></div></div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- ZONES TABLE --}}
    <div class="section-title" style="margin-top: 24px;">Por Zona</div>
    <table>
        <thead>
            <tr>
                <th>Zona</th>
                <th style="text-align:center">Total</th>
                <th style="text-align:center">Pendientes</th>
                <th style="text-align:center">En Progreso</th>
                <th style="text-align:center">Completadas</th>
                <th style="text-align:center">Vencidas</th>
            </tr>
        </thead>
        <tbody>
            @forelse($stats['zones'] as $zone)
            <tr>
                <td><strong>{{ $zone->name }}</strong> <span style="color:#9ca3af">({{ $zone->code }})</span></td>
                <td style="text-align:center">{{ $zone->tasks_count }}</td>
                <td style="text-align:center">{{ $zone->pending_count }}</td>
                <td style="text-align:center">{{ $zone->in_progress_count }}</td>
                <td style="text-align:center">{{ $zone->done_count }}</td>
                <td style="text-align:center; color:{{ $zone->overdue_count > 0 ? '#dc2626' : '#6b7280' }}">
                    {{ $zone->overdue_count }}
                </td>
            </tr>
            @empty
            <tr><td colspan="6" style="text-align:center;color:#9ca3af">Sin zonas registradas</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- WORKERS TABLE --}}
    <div class="section-title">Por Trabajador</div>
    <table>
        <thead>
            <tr>
                <th>Trabajador</th>
                <th style="text-align:center">Asignadas</th>
                <th style="text-align:center">Pendientes</th>
                <th style="text-align:center">En Progreso</th>
                <th style="text-align:center">Completadas</th>
                <th style="text-align:center">Vencidas</th>
            </tr>
        </thead>
        <tbody>
            @forelse($stats['workers'] as $worker)
            <tr>
                <td><strong>{{ $worker->name }}</strong></td>
                <td style="text-align:center">{{ $worker->assigned_tasks_count }}</td>
                <td style="text-align:center">{{ $worker->pending_count }}</td>
                <td style="text-align:center">{{ $worker->in_progress_count }}</td>
                <td style="text-align:center">{{ $worker->done_count }}</td>
                <td style="text-align:center; color:{{ $worker->overdue_count > 0 ? '#dc2626' : '#6b7280' }}">
                    {{ $worker->overdue_count }}
                </td>
            </tr>
            @empty
            <tr><td colspan="6" style="text-align:center;color:#9ca3af">Sin trabajadores registrados</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- OVERDUE TASKS --}}
    @if($stats['allOverdue']->count() > 0)
    <div class="section-title" style="color:#dc2626; border-color:#dc2626;">&#128308; Tareas Vencidas</div>
    <table>
        <thead>
            <tr>
                <th>Tarea</th>
                <th>Zona</th>
                <th>Asignado a</th>
                <th style="text-align:center">Fecha Venc.</th>
                <th style="text-align:center">Días vencida</th>
                <th style="text-align:center">Prioridad</th>
            </tr>
        </thead>
        <tbody>
            @foreach($stats['allOverdue'] as $task)
            @php
                $days     = now()->diffInDays($task->due_date);
                $zona     = $task->zone?->name ?? '—';
                $asignado = $task->assignee?->name ?? 'Sin asignar';
                $prioKey  = $task->priority;
            @endphp
            <tr>
                <td>{{ $task->title }}</td>
                <td>{{ $zona }}</td>
                <td>{{ $asignado }}</td>
                <td style="text-align:center">{{ $task->due_date->format('d/m/Y') }}</td>
                <td style="text-align:center; color:#dc2626; font-weight:bold">{{ $days }}d</td>
                <td style="text-align:center">
                    <span class="badge badge-{{ $prioKey }}">
                        {{ \App\Models\Task::PRIORITIES[$prioKey] ?? $prioKey }}
                    </span>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    <div class="footer">
        Reporte generado automáticamente por TaskFlow &bull; {{ $date }}
    </div>

</div>
</body>
</html>
