@extends('layouts.app')
@section('title', $task->title)
@section('content')
<div class="space-y-6" x-data="{
    showProgressForm: false,
    showAttachForm: false,
    lightbox: false,
    lightboxSrc: '',
    lightboxName: '',
    openLightbox(src, name) { this.lightboxSrc = src; this.lightboxName = name; this.lightbox = true; },
}">
    <!-- Header -->
    <div class="flex items-start justify-between">
        <div>
            <div class="flex items-center space-x-2 text-sm text-gray-500 mb-1">
                <a href="{{ route('tasks.index') }}" class="hover:text-blue-600">Tareas</a>
                <i class="fas fa-chevron-right text-xs"></i>
                <span>{{ $task->title }}</span>
            </div>
            <h1 class="text-2xl font-bold text-gray-800">{{ $task->title }}</h1>
            <div class="flex flex-wrap items-center gap-2 mt-2">
                @include('partials.status-badge', ['status' => $task->status])
                @php $pColors = ['urgent' => 'red', 'high' => 'orange', 'medium' => 'blue', 'low' => 'gray']; @endphp
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-{{ $pColors[$task->priority] ?? 'gray' }}-100 text-{{ $pColors[$task->priority] ?? 'gray' }}-700">
                    <i class="fas fa-flag mr-1 text-xs"></i>
                    {{ \App\Models\Task::PRIORITIES[$task->priority] ?? $task->priority }}
                </span>
                @if($task->zone)
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600">
                    <i class="fas fa-map-marker-alt mr-1 text-xs"></i>
                    {{ $task->zone->name }}
                </span>
                @endif
            </div>
        </div>
        @hasrole('admin|supervisor')
        <div class="flex items-center space-x-2">
            <a href="{{ route('tasks.edit', $task) }}" class="flex items-center space-x-1 px-3 py-2 border border-gray-300 rounded-lg text-sm text-gray-600 hover:bg-gray-50">
                <i class="fas fa-edit"></i>
                <span>Editar</span>
            </a>
            <form method="POST" action="{{ route('tasks.destroy', $task) }}" class="swal-confirm"
                  data-title="¿Eliminar tarea?"
                  data-text="Esta acción no se puede deshacer. Se eliminará la tarea y todos sus datos."
                  data-icon="warning"
                  data-confirm-text="Sí, eliminar"
                  data-confirm-color="#ef4444">
                @csrf @method('DELETE')
                <button type="submit" class="flex items-center space-x-1 px-3 py-2 border border-red-200 rounded-lg text-sm text-red-600 hover:bg-red-50">
                    <i class="fas fa-trash"></i>
                </button>
            </form>
        </div>
        @endhasrole
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Content -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Task Details -->
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h2 class="font-semibold text-gray-700 mb-4">Detalles de la Tarea</h2>
                @if($task->description)
                <div class="mb-4 text-gray-700 leading-relaxed">{{ $task->description }}</div>
                @endif

                <!-- Progress Bar -->
                <div class="mb-4">
                    <div class="flex justify-between text-sm mb-1">
                        <span class="text-gray-600 font-medium">Progreso general</span>
                        <span class="text-blue-600 font-bold">{{ $task->progress_percent }}%</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-3">
                        <div class="bg-gradient-to-r from-blue-500 to-blue-600 h-3 rounded-full transition-all duration-500"
                             style="width: {{ $task->progress_percent }}%"></div>
                    </div>
                </div>

                <!-- Quick Status Update (workers) -->
                @if(auth()->user()->isWorker() && $task->assigned_to === auth()->id())
                <form method="POST" action="{{ route('tasks.update', $task) }}" class="flex items-center space-x-3 mt-4 pt-4 border-t">
                    @csrf @method('PUT')
                    <select name="status" class="flex-1 px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        @foreach(\App\Models\Task::STATUSES as $key => $label)
                        <option value="{{ $key }}" {{ $task->status === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-700">
                        Actualizar Estado
                    </button>
                </form>
                @endif

                @if($task->notes)
                <div class="mt-4 p-3 bg-yellow-50 border border-yellow-100 rounded-lg text-sm text-gray-700">
                    <p class="font-medium text-yellow-800 mb-1"><i class="fas fa-sticky-note mr-1"></i>Notas</p>
                    {{ $task->notes }}
                </div>
                @endif
            </div>

            <!-- Progress Updates -->
            <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h2 class="font-semibold text-gray-700">Avances del Día <span class="text-gray-400 text-sm font-normal">({{ $task->progress->count() }})</span></h2>
                    <button @click="showProgressForm = !showProgressForm"
                            class="flex items-center space-x-1 bg-green-600 hover:bg-green-700 text-white px-3 py-2 rounded-lg text-sm">
                        <i class="fas fa-plus text-xs"></i>
                        <span>Registrar Avance</span>
                    </button>
                </div>

                <!-- Progress Form -->
                <div x-show="showProgressForm" x-cloak class="px-6 py-4 bg-green-50 border-b border-green-100">
                    <form method="POST" action="{{ route('tasks.progress.store', $task) }}" enctype="multipart/form-data">
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-3">
                            <div class="md:col-span-2">
                                <label class="block text-xs font-medium text-gray-600 mb-1">Descripción del avance *</label>
                                <textarea name="description" rows="3" required
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500 focus:outline-none"
                                    placeholder="Describe el trabajo realizado hoy..."></textarea>
                            </div>
                            <div class="space-y-3">
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 mb-1">% Completado *</label>
                                    <input type="number" name="percent_complete" min="0" max="100" value="{{ $task->progress_percent }}" required
                                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500 focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 mb-1">Fecha de trabajo *</label>
                                    <input type="date" name="work_date" value="{{ date('Y-m-d') }}" required
                                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500 focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 mb-1">Horas trabajadas</label>
                                    <input type="number" name="hours_worked" min="0" max="24"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-green-500 focus:outline-none"
                                        placeholder="0">
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="block text-xs font-medium text-gray-600 mb-1">
                                <i class="fas fa-paperclip mr-1"></i>Adjuntar archivos (fotos, documentos)
                            </label>
                            <input type="file" name="files[]" multiple accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.txt,.mp4,.avi"
                                class="block w-full text-sm text-gray-500 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-green-100 file:text-green-700 hover:file:bg-green-200">
                            <p class="text-xs text-gray-400 mt-1">Máximo 20MB por archivo. Formatos: imágenes, PDF, Word, Excel, videos</p>
                        </div>
                        <div class="flex justify-end space-x-2">
                            <button type="button" @click="showProgressForm = false"
                                class="px-4 py-2 border border-gray-300 rounded-lg text-sm text-gray-600 hover:bg-gray-50">
                                Cancelar
                            </button>
                            <button type="submit"
                                class="bg-green-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-green-700">
                                <i class="fas fa-save mr-1"></i>Guardar Avance
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Progress List -->
                <div class="divide-y divide-gray-50">
                    @forelse($task->progress as $prog)
                    @php $canEdit = auth()->id() === $prog->user_id || auth()->user()->isAdmin() || auth()->user()->isSupervisor(); @endphp
                    <div class="px-6 py-4" x-data="{ editing: false }">

                        {{-- View mode --}}
                        <div x-show="!editing">
                            <div class="flex items-start justify-between mb-2">
                                <div class="flex items-center space-x-3">
                                    <div class="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center text-white text-xs font-bold flex-shrink-0">
                                        {{ strtoupper(substr($prog->user->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium text-gray-800">{{ $prog->user->name }}</p>
                                        <p class="text-xs text-gray-400">
                                            {{ $prog->work_date->format('d/m/Y') }}
                                            @if($prog->hours_worked) · {{ $prog->hours_worked }}h trabajadas @endif
                                        </p>
                                    </div>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-700">
                                        {{ $prog->percent_complete }}%
                                    </span>
                                    @if($canEdit)
                                    <button @click="editing = true"
                                            class="w-7 h-7 flex items-center justify-center text-gray-400 hover:text-blue-600 hover:bg-blue-50 rounded transition-colors"
                                            title="Editar avance">
                                        <i class="fas fa-pencil-alt text-xs"></i>
                                    </button>
                                    <form method="POST" action="{{ route('tasks.progress.destroy', [$task, $prog]) }}"
                                          class="swal-confirm"
                                          data-title="¿Eliminar avance?"
                                          data-text="Se eliminarán también los archivos adjuntos de este avance."
                                          data-icon="warning"
                                          data-confirm-text="Sí, eliminar"
                                          data-confirm-color="#ef4444">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                                class="w-7 h-7 flex items-center justify-center text-gray-400 hover:text-red-600 hover:bg-red-50 rounded transition-colors"
                                                title="Eliminar avance">
                                            <i class="fas fa-trash text-xs"></i>
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </div>
                            <p class="text-sm text-gray-700 ml-11 leading-relaxed">{{ $prog->description }}</p>

                            @if($prog->attachments->count() > 0)
                            <div class="ml-11 mt-3 grid grid-cols-2 sm:grid-cols-4 gap-2">
                                @foreach($prog->attachments as $att)
                                <div class="border border-gray-200 rounded-lg overflow-hidden bg-gray-50 group">
                                    @if($att->isImage())
                                    <div class="relative cursor-pointer"
                                         @click="openLightbox('{{ asset('storage/' . $att->file_path) }}', '{{ addslashes($att->original_name) }}')">
                                        <img src="{{ asset('storage/' . $att->file_path) }}" alt="{{ $att->original_name }}"
                                             class="w-full h-24 object-cover group-hover:opacity-80 transition-opacity">
                                        <div class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity bg-black/20">
                                            <i class="fas fa-search-plus text-white text-lg drop-shadow"></i>
                                        </div>
                                    </div>
                                    @elseif($att->file_type === 'video')
                                    <div class="w-full h-24 flex flex-col items-center justify-center bg-purple-50 cursor-pointer"
                                         @click="openLightbox('{{ asset('storage/' . $att->file_path) }}', '{{ addslashes($att->original_name) }}')">
                                        <i class="fas fa-play-circle text-3xl text-purple-400"></i>
                                        <span class="text-xs text-purple-400 mt-1">Video</span>
                                    </div>
                                    @else
                                    <div class="w-full h-24 flex flex-col items-center justify-center bg-gray-100">
                                        @if($att->file_type === 'document')
                                        <i class="fas fa-file-alt text-3xl text-red-400"></i>
                                        @else
                                        <i class="fas fa-file text-3xl text-gray-400"></i>
                                        @endif
                                    </div>
                                    @endif
                                    <div class="px-2 py-1 flex items-center justify-between bg-white">
                                        <span class="text-xs text-gray-500 truncate flex-1" title="{{ $att->original_name }}">{{ Str::limit($att->original_name, 18) }}</span>
                                        <a href="{{ route('tasks.attachments.download', [$task, $att]) }}"
                                           class="text-blue-500 hover:text-blue-700 ml-1 flex-shrink-0" title="Descargar">
                                            <i class="fas fa-download text-xs"></i>
                                        </a>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                            @endif
                        </div>

                        {{-- Edit mode --}}
                        @if($canEdit)
                        <div x-show="editing" x-cloak class="bg-amber-50 border border-amber-200 rounded-lg p-4">
                            <p class="text-xs font-semibold text-amber-700 mb-3"><i class="fas fa-pencil-alt mr-1"></i>Editando avance</p>
                            <form method="POST" action="{{ route('tasks.progress.update', [$task, $prog]) }}">
                                @csrf @method('PUT')
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-3">
                                    <div class="md:col-span-2">
                                        <label class="block text-xs font-medium text-gray-600 mb-1">Descripción *</label>
                                        <textarea name="description" rows="3" required
                                            class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">{{ $prog->description }}</textarea>
                                    </div>
                                    <div class="space-y-3">
                                        <div>
                                            <label class="block text-xs font-medium text-gray-600 mb-1">% Completado *</label>
                                            <input type="number" name="percent_complete" min="0" max="100"
                                                   value="{{ $prog->percent_complete }}" required
                                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-gray-600 mb-1">Fecha de trabajo *</label>
                                            <input type="date" name="work_date"
                                                   value="{{ $prog->work_date->format('Y-m-d') }}" required
                                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-gray-600 mb-1">Horas trabajadas</label>
                                            <input type="number" name="hours_worked" min="0" max="24"
                                                   value="{{ $prog->hours_worked }}"
                                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                        </div>
                                    </div>
                                </div>
                                <div class="flex justify-end space-x-2">
                                    <button type="button" @click="editing = false"
                                            class="px-4 py-2 border border-gray-300 rounded-lg text-sm text-gray-600 hover:bg-gray-50">
                                        Cancelar
                                    </button>
                                    <button type="submit"
                                            class="bg-amber-500 hover:bg-amber-600 text-white px-4 py-2 rounded-lg text-sm">
                                        <i class="fas fa-save mr-1"></i>Guardar cambios
                                    </button>
                                </div>
                            </form>
                        </div>
                        @endif
                    </div>
                    @empty
                    <div class="px-6 py-10 text-center text-gray-400">
                        <i class="fas fa-clipboard-check text-3xl mb-2 opacity-30"></i>
                        <p class="text-sm">No hay avances registrados aún</p>
                    </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Task Info Card -->
            <div class="bg-white rounded-xl shadow-sm p-6 space-y-4">
                <h3 class="font-semibold text-gray-700">Información</h3>

                <div class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-500">Asignado a</span>
                        <span class="font-medium text-gray-800">{{ $task->assignee->name ?? 'Sin asignar' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Creado por</span>
                        <span class="font-medium text-gray-800">{{ $task->creator->name }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Creado el</span>
                        <span class="font-medium text-gray-800">{{ $task->created_at->format('d/m/Y') }}</span>
                    </div>
                    @if($task->due_date)
                    <div class="flex justify-between">
                        <span class="text-gray-500">Fecha límite</span>
                        <span class="font-medium {{ $task->due_date->isPast() && $task->status !== 'done' ? 'text-red-600' : 'text-gray-800' }}">
                            {{ $task->due_date->format('d/m/Y') }}
                            @if($task->due_date->isPast() && $task->status !== 'done')
                            <span class="text-xs">(Vencida)</span>
                            @endif
                        </span>
                    </div>
                    @endif
                    <div class="flex justify-between">
                        <span class="text-gray-500">Zona</span>
                        <span class="font-medium text-gray-800">{{ $task->zone->name ?? '-' }}</span>
                    </div>
                </div>
            </div>

            <!-- Attachments -->
            <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="font-semibold text-gray-700">Archivos Adjuntos <span class="text-gray-400 font-normal text-sm">({{ $task->attachments->count() }})</span></h3>
                    <button @click="showAttachForm = !showAttachForm"
                            class="text-blue-600 hover:text-blue-800 text-sm">
                        <i class="fas fa-plus"></i>
                    </button>
                </div>

                <div x-show="showAttachForm" x-cloak class="px-4 py-3 bg-blue-50 border-b border-blue-100">
                    <form method="POST" action="{{ route('tasks.attachments.upload', $task) }}" enctype="multipart/form-data">
                        @csrf
                        <input type="file" name="file" required accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.txt,.mp4"
                            class="block w-full text-xs text-gray-500 mb-2 file:mr-2 file:py-1 file:px-2 file:rounded file:border-0 file:text-xs file:bg-blue-100 file:text-blue-700">
                        <div class="flex space-x-2">
                            <button type="submit" class="flex-1 bg-blue-600 text-white py-1.5 rounded text-xs hover:bg-blue-700">
                                Subir
                            </button>
                            <button type="button" @click="showAttachForm = false"
                                class="flex-1 border border-gray-300 py-1.5 rounded text-xs text-gray-600 hover:bg-gray-50">
                                Cancelar
                            </button>
                        </div>
                    </form>
                </div>

                <div class="divide-y divide-gray-50">
                    @forelse($task->attachments as $att)
                    <div class="px-4 py-3 flex items-center space-x-3">
                        <div class="w-8 h-8 flex items-center justify-center rounded bg-gray-100 flex-shrink-0">
                            @if($att->isImage())
                            <i class="fas fa-image text-green-500 text-sm"></i>
                            @elseif($att->file_type === 'document')
                            <i class="fas fa-file-alt text-red-500 text-sm"></i>
                            @elseif($att->file_type === 'video')
                            <i class="fas fa-film text-purple-500 text-sm"></i>
                            @else
                            <i class="fas fa-file text-gray-500 text-sm"></i>
                            @endif
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-medium text-gray-800 truncate">{{ $att->original_name }}</p>
                            <p class="text-xs text-gray-400">{{ $att->size_human }}</p>
                        </div>
                        <div class="flex items-center space-x-1">
                            <a href="{{ route('tasks.attachments.download', [$task, $att]) }}"
                               class="w-6 h-6 flex items-center justify-center text-blue-500 hover:text-blue-700 rounded hover:bg-blue-50">
                                <i class="fas fa-download text-xs"></i>
                            </a>
                            <form method="POST" action="{{ route('tasks.attachments.delete', [$task, $att]) }}"
                                  class="swal-confirm"
                                  data-title="¿Eliminar archivo?"
                                  data-text="El archivo se eliminará permanentemente."
                                  data-icon="warning"
                                  data-confirm-text="Sí, eliminar"
                                  data-confirm-color="#ef4444">
                                @csrf @method('DELETE')
                                <button type="submit"
                                    class="w-6 h-6 flex items-center justify-center text-red-400 hover:text-red-600 rounded hover:bg-red-50">
                                    <i class="fas fa-times text-xs"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                    @empty
                    <div class="px-4 py-6 text-center text-gray-400 text-xs">
                        <i class="fas fa-paperclip text-2xl mb-1 opacity-30"></i>
                        <p>Sin archivos adjuntos</p>
                    </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Lightbox --}}
    <div x-show="lightbox" x-cloak
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click.self="lightbox = false"
         @keydown.escape.window="lightbox = false"
         class="fixed inset-0 z-[999] bg-black/80 flex items-center justify-center p-4">

        <div class="relative max-w-4xl w-full max-h-full flex flex-col items-center">
            {{-- Close button --}}
            <button @click="lightbox = false"
                    class="absolute -top-10 right-0 text-white/80 hover:text-white text-2xl w-10 h-10 flex items-center justify-center">
                <i class="fas fa-times"></i>
            </button>

            {{-- Image or Video --}}
            <template x-if="lightboxSrc.match(/\.(mp4|avi|mov|webm)$/i)">
                <video :src="lightboxSrc" controls autoplay
                       class="max-w-full max-h-[80vh] rounded-lg shadow-2xl"></video>
            </template>
            <template x-if="!lightboxSrc.match(/\.(mp4|avi|mov|webm)$/i)">
                <img :src="lightboxSrc" :alt="lightboxName"
                     class="max-w-full max-h-[80vh] rounded-lg shadow-2xl object-contain">
            </template>

            {{-- File name + download --}}
            <div class="mt-3 flex items-center space-x-3 bg-white/10 backdrop-blur px-4 py-2 rounded-full">
                <span class="text-white text-sm" x-text="lightboxName"></span>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .line-clamp-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
</style>
@endpush

