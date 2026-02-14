<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\RendezVous;

class RendezVousController extends Controller
{
    public function index()
    {
        return response()->json(RendezVous::with(['patient','medecin'])->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'medecin_id' => 'required|exists:medecins,id',
            'date_rdv' => 'required|date',
            'statut' => 'nullable|string|max:50',
        ]);

        $rdv = RendezVous::create($data);
        return response()->json($rdv->load(['patient','medecin']), 201);
    }

    public function show($id)
    {
        $rdv = RendezVous::with(['patient','medecin'])->findOrFail($id);
        return response()->json($rdv);
    }

    public function update(Request $request, $id)
    {
        $rdv = RendezVous::findOrFail($id);

        $data = $request->validate([
            'patient_id' => 'sometimes|required|exists:patients,id',
            'medecin_id' => 'sometimes|required|exists:medecins,id',
            'date_rdv' => 'sometimes|required|date',
            'statut' => 'nullable|string|max:50',
        ]);

        $rdv->update($data);
        return response()->json($rdv->load(['patient','medecin']));
    }

    public function destroy($id)
    {
        $rdv = RendezVous::findOrFail($id);
        $rdv->delete();
        return response()->json(null, 204);
    }
}
