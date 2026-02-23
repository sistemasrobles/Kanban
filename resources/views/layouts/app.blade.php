<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'TaskFlow') — TaskFlow</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        [x-cloak] { display: none !important; }
        .sidebar-link { @apply flex items-center w-full space-x-3 px-3 py-2 rounded-lg text-gray-300 hover:bg-white/10 hover:text-white transition-all text-sm; }
        .sidebar-link.active { @apply bg-white/20 text-white font-medium; }
    </style>
</head>
<body class="bg-gray-100 font-sans" x-data="{ sidebarOpen: true }">

<div class="flex h-screen overflow-hidden">
    {{-- Sidebar --}}
    <aside class="bg-gray-900 text-white transition-all duration-300 flex flex-col flex-shrink-0"
           :class="sidebarOpen ? 'w-64' : 'w-16'">

        {{-- Logo --}}
        <div class="flex items-center h-16 px-4 border-b border-white/10">
            <div class="flex items-center space-x-3 min-w-0">
                <div class="bg-blue-500 rounded-lg p-2 flex-shrink-0">
                    <i class="fas fa-tasks text-white text-sm"></i>
                </div>
                <span class="font-bold text-lg truncate" x-show="sidebarOpen" x-cloak>TaskFlow</span>
            </div>
        </div>

        {{-- Nav --}}
        <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto flex flex-col">
            <a href="{{ route('dashboard') }}"
               class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="fas fa-chart-pie w-5 text-center flex-shrink-0"></i>
                <span x-show="sidebarOpen" x-cloak>Dashboard</span>
            </a>

            <a href="{{ route('tasks.index') }}"
               class="sidebar-link {{ request()->routeIs('tasks.*') && !request()->routeIs('tasks.kanban') ? 'active' : '' }}">
                <i class="fas fa-list-check w-5 text-center flex-shrink-0"></i>
                <span x-show="sidebarOpen" x-cloak>Tareas</span>
            </a>

            <a href="{{ route('tasks.kanban') }}"
               class="sidebar-link {{ request()->routeIs('tasks.kanban') ? 'active' : '' }}">
                <i class="fas fa-columns w-5 text-center flex-shrink-0"></i>
                <span x-show="sidebarOpen" x-cloak>Tablero Kanban</span>
            </a>

            @if(auth()->user()->isAdmin() || auth()->user()->isSupervisor())
            <div class="pt-3">
                <p class="px-3 text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1" x-show="sidebarOpen" x-cloak>Gestión</p>
                <a href="{{ route('users.index') }}"
                   class="sidebar-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                    <i class="fas fa-users w-5 text-center flex-shrink-0"></i>
                    <span x-show="sidebarOpen" x-cloak>Usuarios</span>
                </a>
            </div>
            @endif

            @if(auth()->user()->isAdmin())
            <a href="{{ route('zones.index') }}"
               class="sidebar-link {{ request()->routeIs('zones.*') ? 'active' : '' }}">
                <i class="fas fa-map-marker-alt w-5 text-center flex-shrink-0"></i>
                <span x-show="sidebarOpen" x-cloak>Zonas</span>
            </a>
            @endif
        </nav>

        {{-- User info --}}
        <div class="border-t border-white/10 p-3">
            <div class="flex items-center space-x-3 px-1">
                <div class="w-8 h-8 rounded-full bg-blue-500 flex items-center justify-center flex-shrink-0 text-sm font-bold">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>
                <div class="min-w-0 flex-1" x-show="sidebarOpen" x-cloak>
                    <p class="text-sm font-medium text-white truncate">{{ auth()->user()->name }}</p>
                    <p class="text-xs text-gray-400 truncate capitalize">{{ auth()->user()->getRoleNames()->first() ?? '—' }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}" x-show="sidebarOpen" x-cloak>
                    @csrf
                    <button type="submit" class="text-gray-400 hover:text-white transition-colors" title="Cerrar sesión">
                        <i class="fas fa-sign-out-alt"></i>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Main content --}}
    <div class="flex-1 flex flex-col overflow-hidden">
        {{-- Top bar --}}
        <header class="bg-white border-b border-gray-200 h-16 flex items-center px-4 flex-shrink-0">
            <button @click="sidebarOpen = !sidebarOpen"
                    class="p-2 rounded-lg text-gray-500 hover:bg-gray-100 hover:text-gray-700 transition-colors">
                <i class="fas fa-bars"></i>
            </button>
            <div class="flex-1 ml-4">
                <h2 class="text-lg font-semibold text-gray-800">@yield('title', 'Dashboard')</h2>
            </div>
            <div class="flex items-center space-x-3">
                <a href="{{ route('tasks.create') }}"
                   class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-blue-700 flex items-center space-x-2">
                    <i class="fas fa-plus text-xs"></i>
                    <span>Nueva Tarea</span>
                </a>
            </div>
        </header>

        {{-- Flash messages --}}
        @if(session('success'))
        <div class="bg-green-50 border-l-4 border-green-500 px-4 py-3 mx-4 mt-4 rounded-lg flex items-center justify-between"
             x-data="{ show: true }" x-show="show">
            <div class="flex items-center space-x-2">
                <i class="fas fa-check-circle text-green-500"></i>
                <span class="text-green-700 text-sm">{{ session('success') }}</span>
            </div>
            <button @click="show = false" class="text-green-400 hover:text-green-600">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>
        @endif

        @if(session('error'))
        <div class="bg-red-50 border-l-4 border-red-500 px-4 py-3 mx-4 mt-4 rounded-lg flex items-center justify-between"
             x-data="{ show: true }" x-show="show">
            <div class="flex items-center space-x-2">
                <i class="fas fa-exclamation-circle text-red-500"></i>
                <span class="text-red-700 text-sm">{{ session('error') }}</span>
            </div>
            <button @click="show = false" class="text-red-400 hover:text-red-600">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>
        @endif

        @if($errors->any())
        <div class="bg-red-50 border-l-4 border-red-500 px-4 py-3 mx-4 mt-4 rounded-lg"
             x-data="{ show: true }" x-show="show">
            <div class="flex items-start justify-between">
                <div class="flex items-start space-x-2">
                    <i class="fas fa-exclamation-circle text-red-500 mt-0.5"></i>
                    <ul class="text-red-700 text-sm space-y-1">
                        @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                <button @click="show = false" class="text-red-400 hover:text-red-600 ml-4">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
        </div>
        @endif

        {{-- Page content --}}
        <main class="flex-1 overflow-y-auto p-6">
            @yield('content')
        </main>
    </div>
</div>

@stack('scripts')

<script>
(function () {
    /* ── SweetAlert2: confirmaciones en formularios ── */
    function initSwalForms(root) {
        (root || document).querySelectorAll('form.swal-confirm').forEach(function (form) {
            if (form.dataset.swalBound) return;
            form.dataset.swalBound = '1';
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                Swal.fire({
                    title:              form.dataset.title       || '¿Confirmar acción?',
                    text:               form.dataset.text        || '',
                    icon:               form.dataset.icon        || 'warning',
                    showCancelButton:   true,
                    confirmButtonText:  form.dataset.confirmText || 'Confirmar',
                    cancelButtonText:   'Cancelar',
                    confirmButtonColor: form.dataset.confirmColor || '#3b82f6',
                    cancelButtonColor:  '#6b7280',
                    reverseButtons:     true,
                }).then(function (result) {
                    if (result.isConfirmed) {
                        const btn = form.querySelector('[type="submit"]');
                        if (btn) { btn.disabled = true; btn.classList.add('opacity-60', 'cursor-not-allowed'); }
                        form.submit();
                    }
                });
            });
        });
    }

    /* ── Bloquear botón en submit para evitar duplicados ── */
    document.addEventListener('submit', function (e) {
        if (e.target.classList.contains('swal-confirm')) return;
        const btn = e.target.querySelector('[type="submit"]');
        if (!btn || btn.disabled) return;
        btn.disabled = true;
        btn.dataset.originalHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1 text-xs"></i>Guardando...';
        btn.classList.add('opacity-60', 'cursor-not-allowed');
    });

    /* Inicializar al cargar y re-inicializar si Alpine añade elementos dinámicos */
    document.addEventListener('DOMContentLoaded', function () { initSwalForms(); });
    window.initSwalForms = initSwalForms;
})();
</script>

@if(auth()->user()->isAdmin())
{{-- IA Chat Widget --}}
<div x-data="aiChat()" x-cloak class="fixed bottom-6 right-6 z-50 flex flex-col items-end space-y-3">

    {{-- Chat Panel --}}
    <div x-show="open"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-4 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-4 scale-95"
         class="w-96 bg-white rounded-2xl shadow-2xl border border-gray-200 flex flex-col overflow-hidden"
         style="height: 520px;">

        {{-- Header --}}
        <div class="bg-gradient-to-r from-blue-600 to-indigo-600 px-4 py-3 flex items-center justify-between flex-shrink-0">
            <div class="flex items-center space-x-2">
                <div class="w-8 h-8 bg-white/20 rounded-full flex items-center justify-center">
                    <i class="fas fa-robot text-white text-sm"></i>
                </div>
                <div>
                    <p class="text-white font-semibold text-sm">Asistente IA</p>
                    <p class="text-blue-200 text-xs">Análisis de tareas en tiempo real</p>
                </div>
            </div>
            <div class="flex items-center space-x-1">
                <a href="{{ route('reports.pdf') }}" target="_blank" title="Descargar PDF"
                   class="text-white/60 hover:text-white transition-colors p-1 flex items-center">
                    <i class="fas fa-file-pdf text-xs"></i>
                </a>
                <a href="{{ route('reports.csv') }}" target="_blank" title="Descargar Excel/CSV"
                   class="text-white/60 hover:text-white transition-colors p-1 flex items-center">
                    <i class="fas fa-file-excel text-xs"></i>
                </a>
                <button @click="clearChat()" title="Limpiar chat"
                        class="text-white/60 hover:text-white transition-colors p-1">
                    <i class="fas fa-trash-alt text-xs"></i>
                </button>
                <button @click="open = false" class="text-white/60 hover:text-white transition-colors p-1">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>

        {{-- Messages --}}
        <div class="flex-1 overflow-y-auto p-4 space-y-3 bg-gray-50" x-ref="messagesContainer">

            {{-- Welcome message --}}
            <template x-if="messages.length === 0">
                <div class="flex items-start space-x-2">
                    <div class="w-7 h-7 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-robot text-blue-600 text-xs"></i>
                    </div>
                    <div class="bg-white rounded-2xl rounded-tl-none px-3 py-2 shadow-sm text-sm text-gray-700 max-w-xs">
                        👋 Hola! Soy tu asistente de análisis. Puedo ayudarte con estadísticas de tareas, rendimiento por zona, trabajadores y más. ¿Qué quieres saber?
                    </div>
                </div>
            </template>

            {{-- Message list --}}
            <template x-for="msg in messages" :key="msg.id">
                <div :class="msg.role === 'user' ? 'flex justify-end' : 'flex items-start space-x-2'">
                    <template x-if="msg.role === 'assistant'">
                        <div class="w-7 h-7 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-robot text-blue-600 text-xs"></i>
                        </div>
                    </template>
                    <div :class="msg.role === 'user'
                            ? 'bg-blue-600 text-white rounded-2xl rounded-tr-none px-3 py-2 text-sm max-w-xs shadow-sm'
                            : 'bg-white text-gray-700 rounded-2xl rounded-tl-none px-3 py-2 text-sm max-w-xs shadow-sm'"
                         x-html="formatMessage(msg.content)">
                    </div>
                </div>
            </template>

            {{-- Typing indicator --}}
            <template x-if="loading">
                <div class="flex items-start space-x-2">
                    <div class="w-7 h-7 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-robot text-blue-600 text-xs"></i>
                    </div>
                    <div class="bg-white rounded-2xl rounded-tl-none px-4 py-3 shadow-sm">
                        <div class="flex space-x-1">
                            <div class="w-2 h-2 bg-gray-400 rounded-full animate-bounce" style="animation-delay: 0ms"></div>
                            <div class="w-2 h-2 bg-gray-400 rounded-full animate-bounce" style="animation-delay: 150ms"></div>
                            <div class="w-2 h-2 bg-gray-400 rounded-full animate-bounce" style="animation-delay: 300ms"></div>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        {{-- Quick prompts --}}
        <div class="px-3 py-2 bg-white border-t border-gray-100 flex flex-wrap gap-1.5 flex-shrink-0">
            <button @click="sendQuick('¿Cuántas tareas están vencidas?')"
                    class="text-xs bg-gray-100 hover:bg-blue-100 hover:text-blue-700 text-gray-600 px-2 py-1 rounded-full transition-colors">
                Vencidas
            </button>
            <button @click="sendQuick('¿Qué zona tiene más tareas pendientes?')"
                    class="text-xs bg-gray-100 hover:bg-blue-100 hover:text-blue-700 text-gray-600 px-2 py-1 rounded-full transition-colors">
                Por zona
            </button>
            <button @click="sendQuick('¿Qué trabajador tiene más carga de trabajo?')"
                    class="text-xs bg-gray-100 hover:bg-blue-100 hover:text-blue-700 text-gray-600 px-2 py-1 rounded-full transition-colors">
                Trabajadores
            </button>
            <button @click="sendQuick('Dame un resumen general del estado del sistema')"
                    class="text-xs bg-gray-100 hover:bg-blue-100 hover:text-blue-700 text-gray-600 px-2 py-1 rounded-full transition-colors">
                Resumen
            </button>
        </div>

        {{-- Report download buttons --}}
        <div class="px-3 pb-2 bg-white flex gap-2 flex-shrink-0">
            <a href="{{ route('reports.pdf') }}" target="_blank"
               class="flex-1 flex items-center justify-center space-x-1.5 bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 rounded-lg py-1.5 text-xs font-medium transition-colors">
                <i class="fas fa-file-pdf text-xs"></i>
                <span>Descargar PDF</span>
            </a>
            <a href="{{ route('reports.csv') }}" target="_blank"
               class="flex-1 flex items-center justify-center space-x-1.5 bg-green-50 hover:bg-green-100 text-green-700 border border-green-200 rounded-lg py-1.5 text-xs font-medium transition-colors">
                <i class="fas fa-file-excel text-xs"></i>
                <span>Descargar Excel</span>
            </a>
        </div>

        {{-- Input --}}
        <div class="px-3 pb-3 pt-2 bg-white flex-shrink-0">
            <form @submit.prevent="sendMessage()" class="flex items-end space-x-2">
                <textarea x-model="input"
                          @keydown.enter.prevent="if(!$event.shiftKey) sendMessage()"
                          placeholder="Escribe tu pregunta..."
                          rows="1"
                          :disabled="loading"
                          class="flex-1 px-3 py-2 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none resize-none disabled:opacity-50"
                          style="max-height: 80px;"></textarea>
                <button type="submit"
                        :disabled="loading || !input.trim()"
                        class="w-9 h-9 bg-blue-600 hover:bg-blue-700 disabled:opacity-40 text-white rounded-xl flex items-center justify-center flex-shrink-0 transition-colors">
                    <i class="fas fa-paper-plane text-xs"></i>
                </button>
            </form>
        </div>
    </div>

    {{-- Toggle button --}}
    <button @click="open = !open"
            class="w-14 h-14 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white rounded-full shadow-lg hover:shadow-xl transition-all flex items-center justify-center relative">
        <i class="fas fa-robot text-xl" x-show="!open"></i>
        <i class="fas fa-times text-xl" x-show="open" x-cloak></i>
        {{-- Unread dot --}}
        <span x-show="!open && unread > 0"
              class="absolute -top-1 -right-1 w-5 h-5 bg-red-500 text-white text-xs rounded-full flex items-center justify-center font-bold"
              x-text="unread"></span>
    </button>
</div>

<script>
function aiChat() {
    return {
        open: false,
        loading: false,
        input: '',
        messages: [],
        unread: 0,
        msgCounter: 0,

        sendQuick(text) {
            this.input = text;
            this.sendMessage();
        },

        clearChat() {
            this.messages = [];
            this.unread = 0;
        },

        formatMessage(text) {
            // Simple markdown-like formatting
            return text
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
                .replace(/\*(.*?)\*/g, '<em>$1</em>')
                .replace(/\n/g, '<br>');
        },

        async sendMessage() {
            const text = this.input.trim();
            if (!text || this.loading) return;

            this.input = '';
            this.loading = true;

            this.messages.push({ id: ++this.msgCounter, role: 'user', content: text });
            this.$nextTick(() => this.scrollToBottom());

            // Build history for context (last 8 messages)
            const history = this.messages.slice(-9, -1).map(m => ({
                role: m.role,
                content: m.content,
            }));

            try {
                const res = await fetch('{{ route("chat.ask") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ message: text, history }),
                });

                let data;
                try {
                    data = await res.json();
                } catch {
                    data = { reply: `❌ Error del servidor (HTTP ${res.status}). Revisa el log de Laravel.` };
                }

                const reply = data.reply ?? data.message ?? JSON.stringify(data);
                this.messages.push({ id: ++this.msgCounter, role: 'assistant', content: reply });

                if (!this.open) this.unread++;
            } catch (e) {
                this.messages.push({
                    id: ++this.msgCounter,
                    role: 'assistant',
                    content: '❌ Error de red: ' + e.message,
                });
            } finally {
                this.loading = false;
                this.$nextTick(() => this.scrollToBottom());
            }
        },

        scrollToBottom() {
            const el = this.$refs.messagesContainer;
            if (el) el.scrollTop = el.scrollHeight;
        },

        init() {
            this.$watch('open', val => { if (val) { this.unread = 0; this.$nextTick(() => this.scrollToBottom()); } });
        }
    };
}
</script>
@endif
</body>
</html>
