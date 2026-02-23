<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Zone;
use Illuminate\Http\Request;

class ZoneController extends Controller
{
    public function index(Request $request)
    {
        $query = Zone::query();

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('code', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->boolean('active_only', false)) {
            $query->where('active', true);
        }

        $zones = $query->withCount('users', 'tasks')
                       ->orderBy('name')
                       ->get();

        return response()->json($zones);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:100',
            'code'        => 'required|string|max:10|unique:zones',
            'description' => 'nullable|string',
            'active'      => 'boolean',
        ]);

        $data['code'] = strtoupper($data['code']);
        $zone = Zone::create($data);

        return response()->json($zone, 201);
    }

    public function show(Zone $zone)
    {
        return response()->json($zone->loadCount('users', 'tasks')->load('users:id,name,email'));
    }

    public function update(Request $request, Zone $zone)
    {
        $data = $request->validate([
            'name'        => 'sometimes|string|max:100',
            'code'        => 'sometimes|string|max:10|unique:zones,code,' . $zone->id,
            'description' => 'nullable|string',
            'active'      => 'boolean',
        ]);

        if (isset($data['code'])) {
            $data['code'] = strtoupper($data['code']);
        }

        $zone->update($data);

        return response()->json($zone->fresh());
    }

    public function destroy(Zone $zone)
    {
        if ($zone->users()->exists()) {
            return response()->json(['message' => 'No se puede eliminar: tiene usuarios asignados.'], 422);
        }

        $zone->delete();

        return response()->json(['message' => 'Zona eliminada.']);
    }
}
