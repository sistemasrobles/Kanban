@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<div class="space-y-6">

    {{-- Stats Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
        <div class="bg-white rounded-xl shadow-sm p-4">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-medium text-gray-500 uppercase">Total</span>
                <div class="w-8 h-8 bg-gray-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-tasks text-gray-600 text-sm"></i>
                </div>
            </div>
            <p class="text-2xl font-bold text-gray-800">{{ $stats['total'] }}</p>
        </div>

        <div class="bg-white rounded-xl shadow-sm p-4">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-medium text-gray-500 uppercase">Pendientes</span>
                <div class="w-8 h-8 bg-gray-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-clock text-gray-500 text-sm"></i>
                </div>
            </div>
            <p class="text-2xl font-bold text-gray-700">{{ $stats['pending'] }}</p>
        </div>

        <div class="bg-white rounded-xl shadow-sm p-4">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-medium text-blue-500 uppercase">En Proceso</span>
                <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-spinner text-blue-600 text-sm"></i>
                </div>
            </div>
            <p class="text-2xl font-bold text-blue-700">{{ $stats['in_progress'] }}</p>
        </div>

        <div class="bg-white rounded-xl shadow-sm p-4">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-medium text-yellow-500 uppercase">Revisión</span>
                <div class="w-8 h-8 bg-yellow-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-search text-yellow-600 text-sm"></i>
                </div>
            </div>
            <p class="text-2xl font-bold text-yellow-700">{{ $stats['review'] }}</p>
        </div>

        <div class="bg-white rounded-xl shadow-sm p-4">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-medium text-green-500 uppercase">Completadas</span>
                <div class="w-8 h-8 bg-green-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-check-circle text-green-600 text-sm"></i>
                </div>
            </div>
            <p class="text-2xl font-bold text-green-700">{{ $stats['done'] }}</p>
        </div>

        <div class="bg-white rounded-xl shadow-sm p-4">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-medium text-red-500 uppercase">Vencidas</span>
                <div class="w-8 h-8 bg-red-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-exclamation-triangle text-red-600 text-sm"></i>
                </div>
            </div>
            <p class="text-2xl font-bold text-red-700">{{ $stats['overdue'] }}</p>
        </div>
    </div>

    {{-- Recent Tasks --}}
    <div class="bg-white rounded-xl shadow-sm">
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
            <h2 class="font-semibold text-gray-800">Tareas Recientes</h2>
            <div class="flex items-center space-x-2">
                <a href="{{ route('tasks.kanban') }}" class="text-sm text-gray-500 hover:text-blue-600 flex items-center space-x-1">
                    <i class="fas fa-columns text-xs"></i>
                    <span>Ver Kanban</span>
                </a>
                <span class="text-gray-300">|</span>
                <a href="{{ route('tasks.index') }}" class="text-sm text-blue-600 hover:underline">Ver todas →</a>
            </div>
        </div>

        @if($recentTasks->isEmpty())
        <div class="px-6 py-12 text-center">
            <i class="fas fa-inbox text-gray-300 text-4xl mb-3"></i>
            <p class="text-gray-400 text-sm">No hay tareas recientes</p>
            @if(auth()->user()->isAdmin() || auth()->user()->isSupervisor())
            <a href="{{ route('tasks.create') }}" class="mt-3 inline-flex items-center text-blue-600 text-sm hover:underline">
                <i class="fas fa-plus mr-1 text-xs"></i>Crear primera tarea
            </a>
            @endif
        </div>
        @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 text-left">
                        <th class="px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Tarea</th>
                        <th class="px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Estado</th>
                        <th class="px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Prioridad</th>
                        <th class="px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Zona</th>
                        <th class="px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Asignado a</th>
                        <th class="px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Progreso</th>
                        <th class="px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Vence</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($recentTasks as $task)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-3">
                            <a href="{{ route('tasks.show', $task) }}" class="font-medium text-gray-800 hover:text-blue-600">
                                {{ Str::limit($task->title, 45) }}
                            </a>
                        </td>
                        <td class="px-6 py-3">
                            @include('partials.status-badge', ['status' => $task->status])
                        </td>
                        <td class="px-6 py-3">
                            @php
                                $pColors = ['low'=>'text-gray-500','medium'=>'text-blue-600','high'=>'text-orange-600','urgent'=>'text-red-600'];
                                $pLabels = \App\Models\Task::PRIORITIES;
                            @endphp
                            <span class="text-xs font-medium {{ $pColors[$task->priority] ?? 'text-gray-500' }}">
                                {{ $pLabels[$task->priority] ?? $task->priority }}
                            </span>
                        </td>
                        <td class="px-6 py-3 text-gray-600">{{ $task->zone->name ?? '—' }}</td>
                        <td class="px-6 py-3 text-gray-600">{{ $task->assignee->name ?? 'Sin asignar' }}</td>
                        <td class="px-6 py-3">
                            <div class="flex items-center space-x-2">
                                <div class="flex-1 bg-gray-200 rounded-full h-1.5 w-16">
                                    <div class="bg-blue-500 h-1.5 rounded-full" style="width: {{ $task->progress_percent }}%"></div>
                                </div>
                                <span class="text-xs text-gray-500">{{ $task->progress_percent }}%</span>
                            </div>
                        </td>
                        <td class="px-6 py-3 text-gray-500 text-xs">
                            @if($task->due_date)
                                <span class="{{ $task->due_date->isPast() && $task->status !== 'done' ? 'text-red-600 font-medium' : '' }}">
                                    {{ $task->due_date->format('d/m/Y') }}
                                </span>
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>
</div>
@endsection
