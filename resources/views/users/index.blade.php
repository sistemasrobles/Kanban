@extends('layouts.app')
@section('title', 'Usuarios')
@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Gestión de Usuarios</h1>
            <p class="text-gray-500 text-sm mt-1">{{ $users->total() }} usuarios registrados</p>
        </div>
        @hasrole('admin')
        <a href="{{ route('users.create') }}" class="flex items-center space-x-1 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium">
            <i class="fas fa-plus"></i>
            <span>Nuevo Usuario</span>
        </a>
        @endhasrole
    </div>

    <div class="bg-white rounded-xl shadow-sm p-4">
        <form method="GET" class="flex flex-wrap gap-3">
            <input type="text" name="search" value="{{ request('search') }}"
                class="flex-1 min-w-40 px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                placeholder="Buscar por nombre o email...">
            <select name="role" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="">Todos los roles</option>
                <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Administrador</option>
                <option value="supervisor" {{ request('role') === 'supervisor' ? 'selected' : '' }}>Supervisor</option>
                <option value="worker" {{ request('role') === 'worker' ? 'selected' : '' }}>Trabajador</option>
            </select>
            @hasrole('admin')
            <select name="zone_id" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="">Todas las zonas</option>
                @foreach($zones as $zone)
                <option value="{{ $zone->id }}" {{ request('zone_id') == $zone->id ? 'selected' : '' }}>{{ $zone->name }}</option>
                @endforeach
            </select>
            @endhasrole
            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-700">
                <i class="fas fa-search"></i>
            </button>
        </form>
    </div>

    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Usuario</th>
                    <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider hidden md:table-cell">Zona</th>
                    <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Rol</th>
                    <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider hidden lg:table-cell">Tareas</th>
                    <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Estado</th>
                    <th class="px-6 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($users as $user)
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4">
                        <div class="flex items-center space-x-3">
                            <div class="w-9 h-9 bg-blue-500 rounded-full flex items-center justify-center text-white text-sm font-bold flex-shrink-0">
                                {{ strtoupper(substr($user->name, 0, 1)) }}
                            </div>
                            <div>
                                <p class="font-medium text-gray-800">{{ $user->name }}</p>
                                <p class="text-xs text-gray-400">{{ $user->email }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-4 hidden md:table-cell">
                        <span class="text-gray-600">{{ $user->zone->name ?? '—' }}</span>
                    </td>
                    <td class="px-6 py-4">
                        @php $roleColors = ['admin' => 'red', 'supervisor' => 'purple', 'worker' => 'blue']; $role = $user->getRoleNames()->first(); @endphp
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-{{ $roleColors[$role] ?? 'gray' }}-100 text-{{ $roleColors[$role] ?? 'gray' }}-700 capitalize">
                            {{ $role === 'admin' ? 'Administrador' : ($role === 'supervisor' ? 'Supervisor' : 'Trabajador') }}
                        </span>
                    </td>
                    <td class="px-6 py-4 hidden lg:table-cell">
                        <span class="text-gray-600">{{ $user->assigned_tasks_count }} tareas</span>
                    </td>
                    <td class="px-6 py-4">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $user->active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}">
                            {{ $user->active ? 'Activo' : 'Inactivo' }}
                        </span>
                    </td>
                    <td class="px-6 py-4 text-right">
                        @hasrole('admin')
                        <div class="flex items-center justify-end space-x-2">
                            <a href="{{ route('users.edit', $user) }}" class="text-blue-600 hover:text-blue-800 text-xs" title="Editar">
                                <i class="fas fa-edit"></i>
                            </a>
                            @if($user->id !== auth()->id())
                                @if($user->active)
                                <form method="POST" action="{{ route('users.destroy', $user) }}" class="swal-confirm"
                                      data-title="¿Desactivar usuario?"
                                      data-text="{{ addslashes($user->name) }} quedará inactivo. Sus tareas y datos se conservan. Podrás reactivarlo después."
                                      data-icon="warning"
                                      data-confirm-text="Sí, desactivar"
                                      data-confirm-color="#f97316">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-orange-400 hover:text-orange-600 text-xs" title="Desactivar usuario">
                                        <i class="fas fa-user-slash"></i>
                                    </button>
                                </form>
                                @else
                                <form method="POST" action="{{ route('users.activate', $user) }}" class="swal-confirm"
                                      data-title="¿Reactivar usuario?"
                                      data-text="Se reactivará la cuenta de {{ addslashes($user->name) }}."
                                      data-icon="question"
                                      data-confirm-text="Sí, reactivar"
                                      data-confirm-color="#22c55e">
                                    @csrf
                                    <button type="submit" class="text-green-500 hover:text-green-700 text-xs" title="Reactivar usuario">
                                        <i class="fas fa-user-check"></i>
                                    </button>
                                </form>
                                @endif
                            @endif
                        </div>
                        @endhasrole
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-6 py-12 text-center text-gray-400">
                        <i class="fas fa-users text-4xl mb-3 opacity-30"></i>
                        <p>No se encontraron usuarios</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
        @if($users->hasPages())
        <div class="px-6 py-4 border-t border-gray-100">{{ $users->withQueryString()->links() }}</div>
        @endif
    </div>
</div>
@endsection

