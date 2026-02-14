<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\Facture;

class FactureController extends Controller
{
    public function index()
    {
        return response()->json(Facture::with('patient')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'patient_id' => 'nullable|exists:patients,id',
            'montant' => 'required|numeric|min:0',
            'date_emission' => 'required|date',
            'statut' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'file' => 'nullable|file|mimes:pdf|max:10240',
        ]);

        if ($request->hasFile('file')) {
            $path = $request->file('file')->store('factures', 'public');
            $data['file_path'] = $path;
        }

        $facture = Facture::create($data);
        return response()->json($facture->load('patient'), 201);
    }

    public function show($id)
    {
        $facture = Facture::with('patient')->findOrFail($id);
        return response()->json($facture);
    }

    public function update(Request $request, $id)
    {
        $facture = Facture::findOrFail($id);

        $data = $request->validate([
            'patient_id' => 'nullable|exists:patients,id',
            'montant' => 'sometimes|required|numeric|min:0',
            'date_emission' => 'sometimes|required|date',
            'statut' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'file' => 'nullable|file|mimes:pdf|max:10240',
        ]);

        if ($request->hasFile('file')) {
            // delete old file if exists
            if ($facture->file_path) {
                Storage::disk('public')->delete($facture->file_path);
            }
            $path = $request->file('file')->store('factures', 'public');
            $data['file_path'] = $path;
        }

        $facture->update($data);
        return response()->json($facture->load('patient'));
    }

    public function destroy($id)
    {
        $facture = Facture::findOrFail($id);
        $facture->delete();
        return response()->json(null, 204);
    }
}
