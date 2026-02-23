<?php

use App\Http\Controllers\Web\ChatController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\ReportController;
use App\Http\Controllers\Web\TaskWebController;
use App\Http\Controllers\Web\UserWebController;
use App\Http\Controllers\Web\ZoneWebController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Auth routes
Route::middleware('guest')->group(function () {
    Route::get('/login', fn() => view('auth.login'))->name('login');
    Route::post('/login', function (Request $request) {
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            if (!Auth::user()->active) {
                Auth::logout();
                return back()->withErrors(['email' => 'Tu cuenta está desactivada. Contacta al administrador.'])->onlyInput('email');
            }
            $request->session()->regenerate();
            Auth::user()->update(['last_login_at' => now()]);
            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors(['email' => 'Las credenciales son incorrectas.'])->onlyInput('email');
    });
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    })->name('logout');

    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Tasks — rutas fijas ANTES de rutas con parámetro {task}
    Route::get('/tasks', [TaskWebController::class, 'index'])->name('tasks.index');
    Route::get('/tasks/kanban', [TaskWebController::class, 'kanban'])->name('tasks.kanban');

    // Crear tarea: todos los roles pueden
    Route::get('/tasks/create', [TaskWebController::class, 'create'])->name('tasks.create');
    Route::post('/tasks', [TaskWebController::class, 'store'])->name('tasks.store');

    // Rutas con parámetro {task} después
    Route::get('/tasks/{task}', [TaskWebController::class, 'show'])->name('tasks.show');
    Route::put('/tasks/{task}', [TaskWebController::class, 'update'])->name('tasks.update');
    Route::patch('/tasks/{task}/status', [TaskWebController::class, 'updateStatus'])->name('tasks.status.update');
    Route::post('/tasks/{task}/progress', [TaskWebController::class, 'storeProgress'])->name('tasks.progress.store');
    Route::put('/tasks/{task}/progress/{progress}', [TaskWebController::class, 'updateProgress'])->name('tasks.progress.update');
    Route::delete('/tasks/{task}/progress/{progress}', [TaskWebController::class, 'destroyProgress'])->name('tasks.progress.destroy');
    Route::post('/tasks/{task}/attachments', [TaskWebController::class, 'uploadAttachment'])->name('tasks.attachments.upload');
    Route::get('/tasks/{task}/attachments/{attachment}/download', [TaskWebController::class, 'downloadAttachment'])->name('tasks.attachments.download');
    Route::delete('/tasks/{task}/attachments/{attachment}', [TaskWebController::class, 'deleteAttachment'])->name('tasks.attachments.delete');

    Route::middleware('role:admin|supervisor')->group(function () {
        Route::get('/tasks/{task}/edit', [TaskWebController::class, 'edit'])->name('tasks.edit');
        Route::delete('/tasks/{task}', [TaskWebController::class, 'destroy'])->name('tasks.destroy');
    });

    // Users — rutas fijas ANTES de rutas con parámetro {user}
    Route::middleware('role:admin|supervisor')->group(function () {
        Route::get('/users', [UserWebController::class, 'index'])->name('users.index');
    });
    Route::middleware('role:admin')->group(function () {
        Route::get('/users/create', [UserWebController::class, 'create'])->name('users.create');
        Route::post('/users', [UserWebController::class, 'store'])->name('users.store');
    });

    // Rutas con parámetro {user} después
    Route::middleware('role:admin|supervisor')->group(function () {
        Route::get('/users/{user}', [UserWebController::class, 'show'])->name('users.show');
    });
    Route::middleware('role:admin')->group(function () {
        Route::get('/users/{user}/edit', [UserWebController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserWebController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserWebController::class, 'destroy'])->name('users.destroy');
        Route::post('/users/{user}/activate', [UserWebController::class, 'activate'])->name('users.activate');
    });

    // Zones (Admin only)
    Route::middleware('role:admin')->group(function () {
        Route::resource('zones', ZoneWebController::class);
    });

    // AI Chat (Admin only)
    Route::middleware('role:admin')->group(function () {
        Route::post('/chat/ask', [ChatController::class, 'ask'])->name('chat.ask');
    });

    // Reports (Admin only)
    Route::middleware('role:admin')->group(function () {
        Route::get('/reports/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');
        Route::get('/reports/csv', [ReportController::class, 'csv'])->name('reports.csv');
    });
});
