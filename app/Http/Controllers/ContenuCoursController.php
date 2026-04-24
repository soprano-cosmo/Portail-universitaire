<?php

namespace App\Http\Controllers;

use App\Models\ContenuCours;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContenuCoursController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = ContenuCours::with(['matiere', 'professeur'])
            ->where('professeur_id', $request->user()->id)
            ->latest();

        if ($request->filled('matiere_id')) {
            $query->where('matiere_id', $request->integer('matiere_id'));
        }

        return response()->json($query->get());
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'matiere_id' => ['required', 'exists:matieres,id'],
            'titre' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'type_support' => ['required', Rule::in(['pdf', 'word', 'video', 'autre'])],
            'chemin_fichier' => ['nullable', 'string', 'max:500'],
            'url_video' => ['nullable', 'url', 'max:500'],
            'publie_le' => ['nullable', 'date'],
        ]);

        $professeurId = $request->user()->id;
        $enseigneMatiere = $request->user()->matieresEnseignees()
            ->where('matieres.id', $validated['matiere_id'])
            ->exists();

        if (! $enseigneMatiere) {
            return response()->json(['message' => 'Vous ne pouvez publier que dans vos matieres.'], 403);
        }

        $validated['professeur_id'] = $professeurId;
        $contenu = ContenuCours::create($validated);

        return response()->json($contenu->load(['matiere', 'professeur']), 201);
    }

    public function show(ContenuCours $contenuCour): JsonResponse
    {
        if ($contenuCour->professeur_id !== request()->user()->id) {
            return response()->json(['message' => 'Acces refuse a ce contenu.'], 403);
        }

        return response()->json($contenuCour->load(['matiere', 'professeur']));
    }

    public function update(Request $request, ContenuCours $contenuCour): JsonResponse
    {
        $validated = $request->validate([
            'matiere_id' => ['sometimes', 'exists:matieres,id'],
            'titre' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'type_support' => ['sometimes', Rule::in(['pdf', 'word', 'video', 'autre'])],
            'chemin_fichier' => ['nullable', 'string', 'max:500'],
            'url_video' => ['nullable', 'url', 'max:500'],
            'publie_le' => ['nullable', 'date'],
        ]);

        if ($contenuCour->professeur_id !== $request->user()->id) {
            return response()->json(['message' => 'Acces refuse a ce contenu.'], 403);
        }

        if (isset($validated['matiere_id'])) {
            $enseigneMatiere = $request->user()->matieresEnseignees()
                ->where('matieres.id', $validated['matiere_id'])
                ->exists();

            if (! $enseigneMatiere) {
                return response()->json(['message' => 'Vous ne pouvez publier que dans vos matieres.'], 403);
            }
        }

        $contenuCour->update($validated);

        return response()->json($contenuCour->fresh()->load(['matiere', 'professeur']));
    }

    public function destroy(ContenuCours $contenuCour): JsonResponse
    {
        if ($contenuCour->professeur_id !== request()->user()->id) {
            return response()->json(['message' => 'Acces refuse a ce contenu.'], 403);
        }

        $contenuCour->delete();

        return response()->json(['message' => 'Contenu de cours supprime avec succes.']);
    }
}
