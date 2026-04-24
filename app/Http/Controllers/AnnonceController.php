<?php

namespace App\Http\Controllers;

use App\Models\Annonce;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnnonceController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Annonce::with('auteur')->latest('publie_le')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'titre' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'publie_le' => ['required', 'date'],
            'publie_par' => ['required', 'exists:users,id'],
        ]);

        $annonce = Annonce::create($validated);

        return response()->json($annonce->load('auteur'), 201);
    }

    public function show(Annonce $annonce): JsonResponse
    {
        return response()->json($annonce->load('auteur'));
    }

    public function update(Request $request, Annonce $annonce): JsonResponse
    {
        $validated = $request->validate([
            'titre' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'string'],
            'publie_le' => ['sometimes', 'date'],
            'publie_par' => ['sometimes', 'exists:users,id'],
        ]);

        $annonce->update($validated);

        return response()->json($annonce->fresh()->load('auteur'));
    }

    public function destroy(Annonce $annonce): JsonResponse
    {
        $annonce->delete();

        return response()->json(['message' => 'Annonce supprimee avec succes.']);
    }
}
