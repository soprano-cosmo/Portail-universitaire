<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Matiere;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InscriptionMatiereController extends Controller
{
    public function syncEtudiants(Request $request, Matiere $matiere): JsonResponse
    {
        $validated = $request->validate([
            'etudiant_ids' => ['required', 'array'],
            'etudiant_ids.*' => ['exists:users,id'],
        ]);

        $invalidEtudiants = User::whereIn('id', $validated['etudiant_ids'])
            ->where('role', '!=', UserRole::ETUDIANT->value)
            ->exists();

        if ($invalidEtudiants) {
            return response()->json(['message' => 'Tous les IDs fournis doivent etre des etudiants.'], 422);
        }

        $horsFiliere = User::whereIn('id', $validated['etudiant_ids'])
            ->where('role', UserRole::ETUDIANT->value)
            ->where('filiere_id', '!=', $matiere->filiere_id)
            ->exists();

        if ($horsFiliere) {
            return response()->json(['message' => 'Les etudiants inscrits doivent appartenir a la filiere de la matiere.'], 422);
        }

        $horsContexteClasse = User::whereIn('id', $validated['etudiant_ids'])
            ->where('role', UserRole::ETUDIANT->value)
            ->where(function ($query) use ($matiere) {
                $query->where('niveau_licence', '!=', $matiere->niveau_licence);
                if ($matiere->classe_id) {
                    $query->orWhere('classe_id', '!=', $matiere->classe_id);
                }
            })
            ->exists();

        if ($horsContexteClasse) {
            return response()->json(['message' => 'Les etudiants doivent correspondre a la classe et au niveau de la matiere.'], 422);
        }

        $matiere->etudiantsInscrits()->sync($validated['etudiant_ids']);

        return response()->json($matiere->fresh()->load(['filiere', 'professeurs', 'etudiantsInscrits']));
    }
}
