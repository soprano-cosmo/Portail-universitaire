<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Classe;
use App\Models\Matiere;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MatiereController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Matiere::with(['filiere', 'classe', 'professeurs'])->latest()->get());
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nom' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:30', 'unique:matieres,code'],
            'niveau_licence' => ['required', 'integer', 'between:1,3'],
            'filiere_id' => ['required', 'exists:filieres,id'],
            'classe_id' => ['nullable', 'exists:classes,id'],
            'professeur_ids' => ['nullable', 'array'],
            'professeur_ids.*' => ['exists:users,id'],
        ]);

        if (! empty($validated['classe_id'])) {
            $classe = Classe::find($validated['classe_id']);
            if (! $classe || $classe->filiere_id !== (int) $validated['filiere_id'] || $classe->niveau_licence !== (int) $validated['niveau_licence']) {
                return response()->json(['message' => 'La classe doit correspondre a la filiere et au niveau de la matiere.'], 422);
            }
        }

        if (! empty($validated['professeur_ids'])) {
            $invalidProfesseurs = User::whereIn('id', $validated['professeur_ids'])
                ->where('role', '!=', UserRole::PROFESSEUR->value)
                ->exists();

            if ($invalidProfesseurs) {
                return response()->json(['message' => 'Tous les IDs fournis doivent etre des professeurs.'], 422);
            }
        }

        $matiere = Matiere::create($validated);

        if (! empty($validated['professeur_ids'])) {
            $matiere->professeurs()->sync($validated['professeur_ids']);
        }

        return response()->json($matiere->load(['filiere', 'classe', 'professeurs']), 201);
    }

    public function show(Matiere $matiere): JsonResponse
    {
        return response()->json($matiere->load(['filiere', 'classe', 'professeurs']));
    }

    public function update(Request $request, Matiere $matiere): JsonResponse
    {
        $validated = $request->validate([
            'nom' => ['sometimes', 'string', 'max:255'],
            'code' => ['sometimes', 'string', 'max:30', 'unique:matieres,code,' . $matiere->id],
            'niveau_licence' => ['sometimes', 'integer', 'between:1,3'],
            'filiere_id' => ['sometimes', 'exists:filieres,id'],
            'classe_id' => ['nullable', 'exists:classes,id'],
            'professeur_ids' => ['nullable', 'array'],
            'professeur_ids.*' => ['exists:users,id'],
        ]);

        $filiereId = $validated['filiere_id'] ?? $matiere->filiere_id;
        $niveau = $validated['niveau_licence'] ?? $matiere->niveau_licence;
        $classeId = array_key_exists('classe_id', $validated) ? $validated['classe_id'] : $matiere->classe_id;
        if (! empty($classeId)) {
            $classe = Classe::find($classeId);
            if (! $classe || $classe->filiere_id !== (int) $filiereId || $classe->niveau_licence !== (int) $niveau) {
                return response()->json(['message' => 'La classe doit correspondre a la filiere et au niveau de la matiere.'], 422);
            }
        }

        if (array_key_exists('professeur_ids', $validated) && ! empty($validated['professeur_ids'])) {
            $invalidProfesseurs = User::whereIn('id', $validated['professeur_ids'])
                ->where('role', '!=', UserRole::PROFESSEUR->value)
                ->exists();

            if ($invalidProfesseurs) {
                return response()->json(['message' => 'Tous les IDs fournis doivent etre des professeurs.'], 422);
            }
        }

        $matiere->update($validated);

        if (array_key_exists('professeur_ids', $validated)) {
            $matiere->professeurs()->sync($validated['professeur_ids'] ?? []);
        }

        return response()->json($matiere->fresh()->load(['filiere', 'classe', 'professeurs']));
    }

    public function destroy(Matiere $matiere): JsonResponse
    {
        $matiere->delete();

        return response()->json(['message' => 'Matiere supprimee avec succes.']);
    }
}
