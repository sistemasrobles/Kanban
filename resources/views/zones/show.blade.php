@extends('layouts.app')
@section('title', $zone->name)
@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div>
        <a href="{{ route('zones.index') }}" class="text-sm text-blue-600 hover:underline">← Zonas</a>
        <div class="flex items-center justify-between mt-1">
            <h1 class="text-2xl font-bold text-gray-800">{{ $zone->name }}</h1>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $zone->active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}">
                {{ $zone->active ? 'Activa' : 'Inactiva' }}
            </span>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm p-6 space-y-4">
        <div class="grid grid-cols-2 gap-4">
            <div>
                <p class="text-xs text-gray-500 uppercase font-medium">Código</p>
                <p class="text-gray-800 font-mono mt-1">{{ $zone->code }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase font-medium">Usuarios</p>
                <p class="text-gray-800 mt-1">{{ $zone->users_count }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase font-medium">Tareas</p>
                <p class="text-gray-800 mt-1">{{ $zone->tasks_count }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase font-medium">Creada</p>
                <p class="text-gray-800 mt-1">{{ $zone->created_at->format('d/m/Y') }}</p>
            </div>
        </div>
        @if($zone->description)
        <div>
            <p class="text-xs text-gray-500 uppercase font-medium">Descripción</p>
            <p class="text-gray-700 mt-1">{{ $zone->description }}</p>
        </div>
        @endif
    </div>

    {{-- Users in zone --}}
    <div class="bg-white rounded-xl shadow-sm">
        <div class="px-6 py-4 border-b border-gray-100">
            <h3 class="font-semibold text-gray-800">Usuarios ({{ $zone->users->count() }})</h3>
        </div>
        @if($zone->users->isEmpty())
        <div class="px-6 py-8 text-center text-gray-400 text-sm">Sin usuarios asignados</div>
        @else
        <div class="divide-y divide-gray-100">
            @foreach($zone->users as $user)
            <div class="px-6 py-3 flex items-center justify-between hover:bg-gray-50">
                <div class="flex items-center space-x-3">
                    <div class="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center text-white text-xs font-bold">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-800">{{ $user->name }}</p>
                        <p class="text-xs text-gray-400">{{ $user->email }}</p>
                    </div>
                </div>
                <a href="{{ route('users.show', $user) }}" class="text-gray-400 hover:text-blue-600 text-sm">
                    <i class="fas fa-external-link-alt"></i>
                </a>
            </div>
            @endforeach
        </div>
        @endif
    </div>

    {{-- Recent tasks --}}
    <div class="bg-white rounded-xl shadow-sm">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <h3 class="font-semibold text-gray-800">Tareas Recientes</h3>
            <a href="{{ route('tasks.index', ['zone_id' => $zone->id]) }}" class="text-sm text-blue-600 hover:underline">Ver todas →</a>
        </div>
        @if($zone->tasks->isEmpty())
        <div class="px-6 py-8 text-center text-gray-400 text-sm">Sin tareas en esta zona</div>
        @else
        <div class="divide-y divide-gray-100">
            @foreach($zone->tasks as $task)
            <div class="px-6 py-3 flex items-center justify-between hover:bg-gray-50">
                <a href="{{ route('tasks.show', $task) }}" class="text-sm font-medium text-gray-800 hover:text-blue-600">
                    {{ Str::limit($task->title, 60) }}
                </a>
                @include('partials.status-badge', ['status' => $task->status])
            </div>
            @endforeach
        </div>
        @endif
    </div>

    <div class="flex justify-end">
        <a href="{{ route('zones.edit', $zone) }}"
           class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-blue-700">
            <i class="fas fa-edit mr-1"></i>Editar Zona
        </a>
    </div>
</div>
@endsection
