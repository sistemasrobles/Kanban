@extends('layouts.app')
@section('title', 'Tablero Kanban')
@section('content')
<div class="space-y-4">
    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div class="flex items-center space-x-3">
            <a href="{{ route('tasks.index') }}"
               class="px-3 py-1.5 border border-gray-300 rounded-lg text-sm text-gray-600 hover:bg-gray-50 flex items-center space-x-2">
                <i class="fas fa-list text-xs"></i>
                <span>Ver Lista</span>
            </a>
            <span class="text-xs text-gray-400 hidden sm:block">
                <i class="fas fa-hand-rock mr-1"></i>Arrastra las tarjetas para cambiar su estado
            </span>
        </div>
        <a href="{{ route('tasks.create') }}"
           class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-blue-700 flex items-center space-x-2">
            <i class="fas fa-plus text-xs"></i>
            <span>Nueva Tarea</span>
        </a>
    </div>

    {{-- Filters --}}
    <div class="bg-white rounded-xl shadow-sm px-4 py-3">
        <form method="GET" class="flex flex-wrap gap-3 items-end">
            <input type="hidden" name="view" value="kanban">
            @if(auth()->user()->isAdmin() || auth()->user()->isSupervisor())
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Zona</label>
                <select name="zone_id" onchange="this.form.submit()"
                    class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    <option value="">Todas las zonas</option>
                    @foreach($zones as $zone)
                    <option value="{{ $zone->id }}" {{ request('zone_id') == $zone->id ? 'selected' : '' }}>{{ $zone->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif
        </form>
    </div>

    {{-- Toast notification --}}
    <div id="kanban-toast"
         class="hidden fixed bottom-24 left-1/2 -translate-x-1/2 z-50 px-4 py-2 rounded-full text-sm font-medium shadow-lg flex items-center space-x-2">
        <i id="kanban-toast-icon" class="fas text-sm"></i>
        <span id="kanban-toast-text"></span>
    </div>

    {{-- Kanban Board --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 items-start">

        @php
        $columns = [
            'pending'     => ['label' => 'Pendiente',   'icon' => 'fa-clock',         'color' => 'bg-gray-500'],
            'in_progress' => ['label' => 'En Proceso',  'icon' => 'fa-spinner',       'color' => 'bg-blue-500'],
            'review'      => ['label' => 'En Revisión', 'icon' => 'fa-search',        'color' => 'bg-yellow-500'],
            'done'        => ['label' => 'Completado',  'icon' => 'fa-check-circle',  'color' => 'bg-green-500'],
            'cancelled'   => ['label' => 'Cancelado',   'icon' => 'fa-times-circle',  'color' => 'bg-red-500'],
        ];
        $priorityDots = [
            'low'    => 'bg-gray-400',
            'medium' => 'bg-blue-500',
            'high'   => 'bg-orange-500',
            'urgent' => 'bg-red-600',
        ];
        @endphp

        @foreach($columns as $status => $col)
        @php $columnTasks = $kanban[$status]['tasks'] ?? collect(); @endphp
        <div class="kanban-column bg-gray-50 rounded-xl border border-gray-200" data-status="{{ $status }}">

            {{-- Column header --}}
            <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
                <div class="flex items-center space-x-2">
                    <div class="w-6 h-6 {{ $col['color'] }} rounded flex items-center justify-center">
                        <i class="fas {{ $col['icon'] }} text-white text-xs"></i>
                    </div>
                    <span class="font-semibold text-gray-700 text-sm">{{ $col['label'] }}</span>
                </div>
                <span class="column-count bg-gray-200 text-gray-600 text-xs font-semibold px-2 py-0.5 rounded-full">
                    {{ $columnTasks->count() }}
                </span>
            </div>

            {{-- Sortable task list --}}
            <div class="sortable-list p-3 space-y-2 min-h-28" data-column="{{ $status }}">

                @foreach($columnTasks as $task)
                <div class="task-card bg-white rounded-lg border border-gray-200 p-3 cursor-grab active:cursor-grabbing hover:border-blue-300 hover:shadow-sm transition-all group"
                     data-task-id="{{ $task->id }}"
                     data-task-url="{{ route('tasks.show', $task) }}">

                    <div class="flex items-start space-x-2">
                        <div class="mt-1.5 w-2 h-2 rounded-full flex-shrink-0 {{ $priorityDots[$task->priority] ?? 'bg-gray-400' }}"></div>
                        <p class="text-sm font-medium text-gray-800 group-hover:text-blue-600 leading-tight pointer-events-none">
                            {{ Str::limit($task->title, 60) }}
                        </p>
                    </div>

                    <div class="mt-2 flex items-center justify-between text-xs text-gray-400 pointer-events-none">
                        <span><i class="fas fa-map-marker-alt mr-1"></i>{{ $task->zone->name ?? '—' }}</span>
                        @if($task->assignee)
                        <span><i class="fas fa-user mr-1"></i>{{ Str::limit($task->assignee->name, 15) }}</span>
                        @endif
                    </div>

                    @if($task->progress_percent > 0)
                    <div class="mt-2 pointer-events-none">
                        <div class="bg-gray-200 rounded-full h-1">
                            <div class="{{ $col['color'] }} h-1 rounded-full" style="width: {{ $task->progress_percent }}%"></div>
                        </div>
                        <span class="text-xs text-gray-400 mt-0.5 block text-right">{{ $task->progress_percent }}%</span>
                    </div>
                    @endif

                    @if($task->due_date)
                    <div class="mt-2 text-xs pointer-events-none {{ $task->due_date->isPast() && $status !== 'done' ? 'text-red-500 font-medium' : 'text-gray-400' }}">
                        <i class="fas fa-calendar-alt mr-1"></i>{{ $task->due_date->format('d/m/Y') }}
                    </div>
                    @endif

                    @if($task->attachments_count)
                    <div class="mt-1 text-xs text-gray-400 pointer-events-none">
                        <i class="fas fa-paperclip mr-1"></i>{{ $task->attachments_count }} adjuntos
                    </div>
                    @endif
                </div>
                @endforeach

                <p class="empty-placeholder text-center text-gray-400 text-xs py-6 {{ $columnTasks->isEmpty() ? '' : 'hidden' }}">Sin tareas</p>
            </div>
        </div>
        @endforeach
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.3/Sortable.min.js"></script>
<script>
(function () {
    const csrf    = document.querySelector('meta[name="csrf-token"]').content;
    const baseUrl = '{{ url("/tasks") }}';
    let isDragging = false;

    function toast(msg, type) {
        const el   = document.getElementById('kanban-toast');
        const icon = document.getElementById('kanban-toast-icon');
        const text = document.getElementById('kanban-toast-text');
        text.textContent = msg;
        el.className = 'fixed bottom-24 left-1/2 -translate-x-1/2 z-50 px-4 py-2 rounded-full text-sm font-medium shadow-lg flex items-center space-x-2 ' +
            (type === 'error' ? 'bg-red-500 text-white' : 'bg-green-500 text-white');
        icon.className = 'fas text-sm ' + (type === 'error' ? 'fa-exclamation-triangle' : 'fa-check');
        el.classList.remove('hidden');
        clearTimeout(el._t);
        el._t = setTimeout(() => el.classList.add('hidden'), 2800);
    }

    function updateCount(listEl) {
        const col   = listEl.closest('.kanban-column');
        const badge = col.querySelector('.column-count');
        const cards = listEl.querySelectorAll('.task-card');
        const empty = listEl.querySelector('.empty-placeholder');
        badge.textContent = cards.length;
        if (empty) empty.classList.toggle('hidden', cards.length > 0);
    }

    function revert(evt) {
        const ref = evt.from.children[evt.oldIndex] ?? null;
        evt.from.insertBefore(evt.item, ref);
        updateCount(evt.from);
        updateCount(evt.to);
    }

    const statusLabels = {
        pending: 'Pendiente', in_progress: 'En Proceso',
        review: 'En Revisión', done: 'Completado', cancelled: 'Cancelado'
    };

    document.querySelectorAll('.sortable-list').forEach(function (list) {
        new Sortable(list, {
            group:            'kanban',
            animation:        180,
            ghostClass:       'sortable-ghost',
            chosenClass:      'sortable-chosen',
            dragClass:        'sortable-drag',
            delay:            60,
            delayOnTouchOnly: true,
            onStart: function ()    { isDragging = true;  },
            onEnd:   function (evt) {
                setTimeout(() => { isDragging = false; }, 50);

                updateCount(evt.from);
                updateCount(evt.to);

                const taskId    = evt.item.dataset.taskId;
                const newStatus = evt.to.dataset.column;
                const oldStatus = evt.from.dataset.column;

                if (newStatus === oldStatus) return;

                fetch(baseUrl + '/' + taskId + '/status', {
                    method:  'PATCH',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body:    JSON.stringify({ status: newStatus }),
                })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        toast('Movido a: ' + (statusLabels[newStatus] ?? newStatus));
                    } else {
                        revert(evt);
                        toast(data.error ?? 'No autorizado', 'error');
                    }
                })
                .catch(() => { revert(evt); toast('Error de conexión', 'error'); });
            }
        });
    });

    // Navigate on click (not drag)
    document.querySelectorAll('.task-card').forEach(function (card) {
        card.addEventListener('click', function () {
            if (!isDragging) window.location.href = card.dataset.taskUrl;
        });
    });
})();
</script>

<style>
.sortable-ghost  { opacity: 0.3; border: 2px dashed #93c5fd !important; background: #eff6ff !important; border-radius: 8px; }
.sortable-chosen { box-shadow: 0 6px 20px rgba(0,0,0,0.15); transform: rotate(0.8deg); }
.sortable-drag   { opacity: 0.95; box-shadow: 0 10px 30px rgba(0,0,0,0.2); }
</style>
@endpush
@endsection
