@extends('layouts.app')
@section('title', $user->name)
@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div>
        <a href="{{ route('users.index') }}" class="text-sm text-blue-600 hover:underline">← Usuarios</a>
        <h1 class="text-2xl font-bold text-gray-800 mt-1">{{ $user->name }}</h1>
    </div>

    <div class="bg-white rounded-xl shadow-sm p-6 space-y-4">
        <div class="flex items-center space-x-4">
            <div class="w-16 h-16 rounded-full bg-blue-500 flex items-center justify-center text-white text-2xl font-bold">
                {{ strtoupper(substr($user->name, 0, 1)) }}
            </div>
            <div>
                <h2 class="text-lg font-semibold text-gray-800">{{ $user->name }}</h2>
                <p class="text-gray-500 text-sm">{{ $user->email }}</p>
                <div class="flex items-center space-x-2 mt-1">
                    @foreach($user->getRoleNames() as $role)
                    <span class="bg-blue-100 text-blue-700 text-xs font-medium px-2 py-0.5 rounded-full capitalize">{{ $role }}</span>
                    @endforeach
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $user->active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}">
                        {{ $user->active ? 'Activo' : 'Inactivo' }}
                    </span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 pt-4 border-t border-gray-100">
            <div>
                <p class="text-xs text-gray-500 uppercase font-medium">Zona</p>
                <p class="text-gray-800 mt-1">{{ $user->zone->name ?? '—' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase font-medium">Teléfono</p>
                <p class="text-gray-800 mt-1">{{ $user->phone ?? '—' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase font-medium">Último acceso</p>
                <p class="text-gray-800 mt-1">{{ $user->last_login_at ? $user->last_login_at->format('d/m/Y H:i') : 'Nunca' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase font-medium">Miembro desde</p>
                <p class="text-gray-800 mt-1">{{ $user->created_at->format('d/m/Y') }}</p>
            </div>
        </div>
    </div>

    {{-- Assigned tasks --}}
    <div class="bg-white rounded-xl shadow-sm">
        <div class="px-6 py-4 border-b border-gray-100">
            <h3 class="font-semibold text-gray-800">Tareas Asignadas ({{ $user->assignedTasks->count() }})</h3>
        </div>
        @if($user->assignedTasks->isEmpty())
        <div class="px-6 py-8 text-center text-gray-400 text-sm">Sin tareas asignadas</div>
        @else
        <div class="divide-y divide-gray-100">
            @foreach($user->assignedTasks as $task)
            <div class="px-6 py-3 flex items-center justify-between hover:bg-gray-50">
                <a href="{{ route('tasks.show', $task) }}" class="text-sm font-medium text-gray-800 hover:text-blue-600">
                    {{ Str::limit($task->title, 60) }}
                </a>
                <div class="flex items-center space-x-3">
                    @include('partials.status-badge', ['status' => $task->status])
                </div>
            </div>
            @endforeach
        </div>
        @endif
    </div>

    @if(auth()->user()->isAdmin())
    <div class="flex justify-end space-x-3">
        <a href="{{ route('users.edit', $user) }}"
           class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-blue-700">
            <i class="fas fa-edit mr-1"></i>Editar Usuario
        </a>
    </div>
    @endif
</div>
@endsection
