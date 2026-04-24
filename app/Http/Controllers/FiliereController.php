<?php

namespace App\Http\Controllers;

use App\Models\Filiere;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FiliereController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Filiere::with(['utilisateurs', 'matieres'])->latest()->get());
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'niveau_licence' => ['required', 'integer', 'between:1,3'],
            'nom' => [
                'required',
                'string',
                'max:255',
                Rule::unique('filieres')->where(fn ($query) => $query
                    ->where('niveau_licence', $request->integer('niveau_licence'))),
            ],
            'est_specialisation' => ['nullable', 'boolean'],
        ]);

        $filiere = Filiere::create($validated);

        return response()->json($filiere, 201);
    }

    public function show(Filiere $filiere): JsonResponse
    {
        return response()->json($filiere->load(['utilisateurs', 'matieres']));
    }

    public function update(Request $request, Filiere $filiere): JsonResponse
    {
        $niveau = $request->integer('niveau_licence', $filiere->niveau_licence);

        $validated = $request->validate([
            'niveau_licence' => ['sometimes', 'integer', 'between:1,3'],
            'nom' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('filieres')->where(fn ($query) => $query
                    ->where('niveau_licence', $niveau))
                    ->ignore($filiere->id),
            ],
            'est_specialisation' => ['sometimes', 'boolean'],
        ]);

        $filiere->update($validated);

        return response()->json($filiere->fresh());
    }

    public function destroy(Filiere $filiere): JsonResponse
    {
        $filiere->delete();

        return response()->json(['message' => 'Filiere supprimee avec succes.']);
    }
}
