@extends('layouts.app')
@section('title', 'Tareas')
@section('content')
<div class="space-y-4">
    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div class="flex items-center space-x-3">
            <a href="{{ route('tasks.kanban') }}"
               class="px-3 py-1.5 border border-gray-300 rounded-lg text-sm text-gray-600 hover:bg-gray-50 flex items-center space-x-2">
                <i class="fas fa-columns text-xs"></i>
                <span>Ver Kanban</span>
            </a>
        </div>
        <a href="{{ route('tasks.create') }}"
           class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-blue-700 flex items-center space-x-2">
            <i class="fas fa-plus text-xs"></i>
            <span>Nueva Tarea</span>
        </a>
    </div>

    {{-- Filters --}}
    <div class="bg-white rounded-xl shadow-sm p-4">
        <form method="GET" action="{{ route('tasks.index') }}" class="flex flex-wrap gap-3 items-end">
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Buscar</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Título..."
                    class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none w-48">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Estado</label>
                <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    <option value="">Todos</option>
                    @foreach(\App\Models\Task::STATUSES as $key => $label)
                    <option value="{{ $key }}" {{ request('status') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Prioridad</label>
                <select name="priority" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    <option value="">Todas</option>
                    @foreach(\App\Models\Task::PRIORITIES as $key => $label)
                    <option value="{{ $key }}" {{ request('priority') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            @if(auth()->user()->isAdmin() || auth()->user()->isSupervisor())
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Zona</label>
                <select name="zone_id" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    <option value="">Todas las zonas</option>
                    @foreach($zones as $zone)
                    <option value="{{ $zone->id }}" {{ request('zone_id') == $zone->id ? 'selected' : '' }}>{{ $zone->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-700">
                <i class="fas fa-search mr-1"></i>Filtrar
            </button>
            @if(request()->hasAny(['search','status','priority','zone_id']))
            <a href="{{ route('tasks.index') }}" class="px-4 py-2 border border-gray-300 rounded-lg text-sm text-gray-600 hover:bg-gray-50">
                <i class="fas fa-times mr-1"></i>Limpiar
            </a>
            @endif
        </form>
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        @if($tasks->isEmpty())
        <div class="px-6 py-16 text-center">
            <i class="fas fa-inbox text-gray-300 text-5xl mb-4"></i>
            <p class="text-gray-500 font-medium">No se encontraron tareas</p>
            <p class="text-gray-400 text-sm mt-1">Ajusta los filtros o crea una nueva tarea</p>
        </div>
        @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-100">
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Tarea</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Estado</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Prioridad</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Zona</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Asignado a</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Progreso</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Vence</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($tasks as $task)
                    @php
                        $priorityColors = ['low'=>'text-gray-500','medium'=>'text-blue-600','high'=>'text-orange-600','urgent'=>'text-red-600 font-semibold'];
                    @endphp
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-3">
                            <a href="{{ route('tasks.show', $task) }}" class="font-medium text-gray-800 hover:text-blue-600">
                                {{ Str::limit($task->title, 50) }}
                            </a>
                            @if($task->attachments_count ?? 0)
                            <span class="ml-2 text-gray-400 text-xs"><i class="fas fa-paperclip"></i> {{ $task->attachments_count }}</span>
                            @endif
                        </td>
                        <td class="px-6 py-3">
                            @include('partials.status-badge', ['status' => $task->status])
                        </td>
                        <td class="px-6 py-3">
                            <span class="text-xs {{ $priorityColors[$task->priority] ?? 'text-gray-500' }}">
                                {{ \App\Models\Task::PRIORITIES[$task->priority] ?? $task->priority }}
                            </span>
                        </td>
                        <td class="px-6 py-3 text-gray-600 text-xs">{{ $task->zone->name ?? '—' }}</td>
                        <td class="px-6 py-3 text-gray-600 text-xs">{{ $task->assignee->name ?? 'Sin asignar' }}</td>
                        <td class="px-6 py-3">
                            <div class="flex items-center space-x-2">
                                <div class="bg-gray-200 rounded-full h-1.5 w-20">
                                    <div class="bg-blue-500 h-1.5 rounded-full" style="width: {{ $task->progress_percent }}%"></div>
                                </div>
                                <span class="text-xs text-gray-500">{{ $task->progress_percent }}%</span>
                            </div>
                        </td>
                        <td class="px-6 py-3 text-xs">
                            @if($task->due_date)
                                <span class="{{ $task->due_date->isPast() && $task->status !== 'done' ? 'text-red-600 font-medium' : 'text-gray-500' }}">
                                    {{ $task->due_date->format('d/m/Y') }}
                                </span>
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </td>
                        <td class="px-6 py-3">
                            <div class="flex items-center space-x-2">
                                <a href="{{ route('tasks.show', $task) }}"
                                   class="text-gray-400 hover:text-blue-600 transition-colors" title="Ver detalle">
                                    <i class="fas fa-eye text-sm"></i>
                                </a>
                                @if(auth()->user()->isAdmin() || auth()->user()->isSupervisor())
                                <a href="{{ route('tasks.edit', $task) }}"
                                   class="text-gray-400 hover:text-yellow-600 transition-colors" title="Editar">
                                    <i class="fas fa-edit text-sm"></i>
                                </a>
                                <form method="POST" action="{{ route('tasks.destroy', $task) }}"
                                      class="swal-confirm"
                                      data-title="¿Eliminar tarea?"
                                      data-text="Esta acción no se puede deshacer."
                                      data-icon="warning"
                                      data-confirm-text="Sí, eliminar"
                                      data-confirm-color="#ef4444">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-gray-400 hover:text-red-600 transition-colors" title="Eliminar">
                                        <i class="fas fa-trash text-sm"></i>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($tasks->hasPages())
        <div class="px-6 py-4 border-t border-gray-100">
            {{ $tasks->appends(request()->query())->links() }}
        </div>
        @endif
        @endif
    </div>
</div>
@endsection

