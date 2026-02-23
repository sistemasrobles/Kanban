@extends('layouts.app')
@section('title', 'Editar Zona')
@section('content')
<div class="max-w-lg mx-auto space-y-6">
    <div>
        <a href="{{ route('zones.index') }}" class="text-sm text-blue-600 hover:underline">← Zonas</a>
        <h1 class="text-2xl font-bold text-gray-800 mt-1">Editar Zona</h1>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-6">
        <form method="POST" action="{{ route('zones.update', $zone) }}">
            @csrf @method('PUT')
            <div class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nombre *</label>
                        <input type="text" name="name" value="{{ old('name', $zone->name) }}" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Código *</label>
                        <input type="text" name="code" value="{{ old('code', $zone->code) }}" required maxlength="10"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none uppercase">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Descripción</label>
                    <textarea name="description" rows="3"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">{{ old('description', $zone->description) }}</textarea>
                </div>
                <div>
                    <label class="flex items-center space-x-2">
                        <input type="hidden" name="active" value="0">
                        <input type="checkbox" name="active" value="1" {{ $zone->active ? 'checked' : '' }} class="h-4 w-4 text-blue-600 rounded">
                        <span class="text-sm text-gray-700">Zona activa</span>
                    </label>
                </div>
            </div>
            <div class="flex justify-end space-x-3 mt-6 pt-4 border-t">
                <a href="{{ route('zones.index') }}" class="px-4 py-2 border border-gray-300 rounded-lg text-sm text-gray-600 hover:bg-gray-50">Cancelar</a>
                <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg text-sm font-medium hover:bg-blue-700">
                    <i class="fas fa-save mr-1"></i>Guardar Cambios
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
