<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Zone;
use Illuminate\Http\Request;

class ZoneWebController extends Controller
{
    public function index(Request $request)
    {
        $zones = Zone::withCount('users', 'tasks')
            ->when($request->filled('search'), fn($q) => $q->where('name', 'like', '%' . $request->search . '%'))
            ->orderBy('name')
            ->paginate(20);

        return view('zones.index', compact('zones'));
    }

    public function create()
    {
        return view('zones.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'        => 'required|string|max:255',
            'code'        => 'required|string|max:50|unique:zones',
            'description' => 'nullable|string',
            'active'      => 'boolean',
        ]);

        Zone::create($request->all());

        return redirect()->route('zones.index')
            ->with('success', 'Zona creada correctamente.');
    }

    public function show(Zone $zone)
    {
        $zone->loadCount('users', 'tasks');
        $zone->load(['users:id,name,email', 'tasks' => fn($q) => $q->latest()->limit(5)]);

        return view('zones.show', compact('zone'));
    }

    public function edit(Zone $zone)
    {
        return view('zones.edit', compact('zone'));
    }

    public function update(Request $request, Zone $zone)
    {
        $request->validate([
            'name'        => 'required|string|max:255',
            'code'        => 'required|string|max:50|unique:zones,code,' . $zone->id,
            'description' => 'nullable|string',
            'active'      => 'boolean',
        ]);

        $zone->update($request->all());

        return redirect()->route('zones.index')
            ->with('success', 'Zona actualizada correctamente.');
    }

    public function destroy(Zone $zone)
    {
        if ($zone->users()->count() > 0) {
            return redirect()->back()
                ->with('error', 'No se puede eliminar una zona con usuarios asignados.');
        }

        $zone->delete();
        return redirect()->route('zones.index')
            ->with('success', 'Zona eliminada correctamente.');
    }
}
