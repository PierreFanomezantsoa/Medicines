<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Medecin;

class MedecinController extends Controller
{
    public function index()
    {
        return response()->json(Medecin::all());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nom' => 'required|string|max:255',
            'specialite' => 'required|string|max:255',
            'telephone' => 'nullable|string|max:50',
        ]);

        $medecin = Medecin::create($data);
        return response()->json($medecin, 201);
    }

    public function show($id)
    {
        $medecin = Medecin::findOrFail($id);
        return response()->json($medecin);
    }

    public function update(Request $request,$id)
    {
        $medecin = Medecin::findOrFail($id);

        $data = $request->validate([
            'nom' => 'sometimes|required|string|max:255',
            'specialite' => 'sometimes|required|string|max:255',
            'telephone' => 'nullable|string|max:50',
        ]);

        $medecin->update($data);
        return response()->json($medecin);
    }

    public function destroy($id)
    {
        $medecin = Medecin::findOrFail($id);
        $medecin->delete();
        return response()->json(null, 204);
    }
}
