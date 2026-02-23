<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserWebController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with('zone:id,name')->withCount('assignedTasks');

        if ($request->user()->isSupervisor()) {
            $query->where('zone_id', $request->user()->zone_id);
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('email', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('role')) {
            $query->role($request->role);
        }

        if ($request->filled('zone_id')) {
            $query->where('zone_id', $request->zone_id);
        }

        $users = $query->orderBy('name')->paginate(20);
        $zones = Zone::where('active', true)->orderBy('name')->get();

        return view('users.index', compact('users', 'zones'));
    }

    public function create()
    {
        $zones = Zone::where('active', true)->orderBy('name')->get();
        return view('users.create', compact('zones'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role'     => 'required|in:admin,supervisor,worker',
            'zone_id'  => 'nullable|exists:zones,id',
            'phone'    => 'nullable|string|max:20',
        ]);

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'zone_id'  => $request->zone_id,
            'phone'    => $request->phone,
            'active'   => true,
        ]);

        $user->assignRole($request->role);

        return redirect()->route('users.index')
            ->with('success', 'Usuario creado correctamente.');
    }

    public function show(User $user)
    {
        $user->load(['zone', 'assignedTasks' => fn($q) => $q->latest()->limit(10)]);
        return view('users.show', compact('user'));
    }

    public function edit(User $user)
    {
        $zones = Zone::where('active', true)->orderBy('name')->get();
        return view('users.edit', compact('user', 'zones'));
    }

    public function update(Request $request, User $user)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8|confirmed',
            'role'     => 'required|in:admin,supervisor,worker',
            'zone_id'  => 'nullable|exists:zones,id',
            'phone'    => 'nullable|string|max:20',
            'active'   => 'boolean',
        ]);

        $user->update([
            'name'    => $request->name,
            'email'   => $request->email,
            'zone_id' => $request->zone_id,
            'phone'   => $request->phone,
            'active'  => $request->boolean('active'),
        ]);

        if ($request->filled('password')) {
            $user->update(['password' => Hash::make($request->password)]);
        }

        $user->syncRoles([$request->role]);

        return redirect()->route('users.index')
            ->with('success', 'Usuario actualizado correctamente.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return redirect()->back()->with('error', 'No puedes desactivar tu propio usuario.');
        }

        $user->update(['active' => false]);
        return redirect()->route('users.index')
            ->with('success', 'Usuario desactivado. Sus datos y tareas se conservan intactos.');
    }

    public function activate(User $user)
    {
        $user->update(['active' => true]);
        return redirect()->route('users.index')
            ->with('success', 'Usuario reactivado correctamente.');
    }
}
