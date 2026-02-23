@extends('layouts.app')
@section('title', 'Zonas')
@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-800">Gestión de Zonas</h1>
        <a href="{{ route('zones.create') }}" class="flex items-center space-x-1 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium">
            <i class="fas fa-plus"></i>
            <span>Nueva Zona</span>
        </a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($zones as $zone)
        <div class="bg-white rounded-xl shadow-sm p-5 border border-gray-100 hover:shadow-md transition-shadow">
            <div class="flex items-start justify-between mb-3">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-blue-100 rounded-xl flex items-center justify-center">
                        <span class="text-blue-700 font-bold text-sm">{{ $zone->code }}</span>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-800">{{ $zone->name }}</h3>
                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-xs {{ $zone->active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}">
                            {{ $zone->active ? 'Activa' : 'Inactiva' }}
                        </span>
                    </div>
                </div>
                <div class="flex items-center space-x-1">
                    <a href="{{ route('zones.edit', $zone) }}" class="w-7 h-7 flex items-center justify-center text-gray-400 hover:text-blue-600 rounded hover:bg-blue-50">
                        <i class="fas fa-edit text-xs"></i>
                    </a>
                    <form method="POST" action="{{ route('zones.destroy', $zone) }}"
                          class="swal-confirm"
                          data-title="¿Eliminar zona?"
                          data-text="Se eliminará la zona '{{ addslashes($zone->name) }}'. Esta acción no se puede deshacer."
                          data-icon="warning"
                          data-confirm-text="Sí, eliminar"
                          data-confirm-color="#ef4444">
                        @csrf @method('DELETE')
                        <button type="submit" class="w-7 h-7 flex items-center justify-center text-gray-400 hover:text-red-600 rounded hover:bg-red-50">
                            <i class="fas fa-trash text-xs"></i>
                        </button>
                    </form>
                </div>
            </div>
            @if($zone->description)
            <p class="text-xs text-gray-500 mb-3">{{ $zone->description }}</p>
            @endif
            <div class="flex items-center space-x-4 text-xs text-gray-500 pt-3 border-t border-gray-50">
                <span><i class="fas fa-users mr-1"></i>{{ $zone->users_count }} usuarios</span>
                <span><i class="fas fa-tasks mr-1"></i>{{ $zone->tasks_count }} tareas</span>
            </div>
        </div>
        @empty
        <div class="col-span-3 text-center py-12 text-gray-400">
            <i class="fas fa-map-marker-alt text-4xl mb-3 opacity-30"></i>
            <p>No hay zonas creadas</p>
        </div>
        @endforelse
    </div>

    @if($zones->hasPages())
    <div class="mt-4">{{ $zones->links() }}</div>
    @endif
</div>
@endsection

