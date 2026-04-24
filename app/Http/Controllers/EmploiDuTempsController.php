<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Classe;
use App\Models\EmploiDuTemps;
use App\Models\Matiere;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmploiDuTempsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = EmploiDuTemps::with(['filiere', 'classe', 'matiere', 'professeur'])->latest();

        if ($request->filled('filiere_id')) {
            $query->where('filiere_id', $request->integer('filiere_id'));
        }

        return response()->json($query->get());
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'filiere_id' => ['required', 'exists:filieres,id'],
            'classe_id' => ['required', 'exists:classes,id'],
            'matiere_id' => ['required', 'exists:matieres,id'],
            'professeur_id' => ['nullable', 'exists:users,id'],
            'jour' => ['required', 'string', 'max:20'],
            'heure_debut' => ['required', 'date_format:H:i'],
            'heure_fin' => ['required', 'date_format:H:i', 'after:heure_debut'],
            'salle' => ['nullable', 'string', 'max:50'],
            'semestre' => ['nullable', 'string', 'max:20'],
        ]);

        $coherenceError = $this->validateEmploiCoherence($validated);
        if ($coherenceError) {
            return response()->json(['message' => $coherenceError], 422);
        }

        $item = EmploiDuTemps::create($validated);

        return response()->json($item->load(['filiere', 'classe', 'matiere', 'professeur']), 201);
    }

    public function show(EmploiDuTemps $emploiDuTemps): JsonResponse
    {
        return response()->json($emploiDuTemps->load(['filiere', 'classe', 'matiere', 'professeur']));
    }

    public function update(Request $request, EmploiDuTemps $emploiDuTemps): JsonResponse
    {
        $validated = $request->validate([
            'filiere_id' => ['sometimes', 'exists:filieres,id'],
            'classe_id' => ['sometimes', 'exists:classes,id'],
            'matiere_id' => ['sometimes', 'exists:matieres,id'],
            'professeur_id' => ['nullable', 'exists:users,id'],
            'jour' => ['sometimes', 'string', 'max:20'],
            'heure_debut' => ['sometimes', 'date_format:H:i'],
            'heure_fin' => ['sometimes', 'date_format:H:i'],
            'salle' => ['nullable', 'string', 'max:50'],
            'semestre' => ['nullable', 'string', 'max:20'],
        ]);

        $payload = [
            'filiere_id' => $validated['filiere_id'] ?? $emploiDuTemps->filiere_id,
            'classe_id' => $validated['classe_id'] ?? $emploiDuTemps->classe_id,
            'matiere_id' => $validated['matiere_id'] ?? $emploiDuTemps->matiere_id,
            'professeur_id' => array_key_exists('professeur_id', $validated) ? $validated['professeur_id'] : $emploiDuTemps->professeur_id,
        ];

        $coherenceError = $this->validateEmploiCoherence($payload);
        if ($coherenceError) {
            return response()->json(['message' => $coherenceError], 422);
        }

        $emploiDuTemps->update($validated);

        return response()->json($emploiDuTemps->fresh()->load(['filiere', 'classe', 'matiere', 'professeur']));
    }

    public function destroy(EmploiDuTemps $emploiDuTemps): JsonResponse
    {
        $emploiDuTemps->delete();

        return response()->json(['message' => 'Emploi du temps supprime avec succes.']);
    }

    private function validateEmploiCoherence(array $data): ?string
    {
        $matiere = Matiere::find($data['matiere_id']);

        if (! $matiere) {
            return 'Matiere introuvable.';
        }

        if ($matiere->filiere_id !== (int) $data['filiere_id']) {
            return 'La matiere doit appartenir a la meme filiere que l emploi du temps.';
        }

        $classe = Classe::find($data['classe_id']);
        if (! $classe) {
            return 'Classe introuvable.';
        }
        if ($classe->filiere_id !== (int) $data['filiere_id'] || $classe->niveau_licence !== $matiere->niveau_licence) {
            return 'Classe, filiere et niveau de la matiere doivent etre coherents.';
        }

        if (! empty($data['professeur_id'])) {
            $professeur = User::find($data['professeur_id']);

            if (! $professeur || $professeur->role->value !== UserRole::PROFESSEUR->value) {
                return 'Le professeur fourni doit avoir le role professeur.';
            }

            $enseigneMatiere = $professeur->affectationsProfesseur()
                ->where('matiere_id', $matiere->id)
                ->where('classe_id', $classe->id)
                ->exists();

            if (! $enseigneMatiere) {
                return 'Le professeur choisi doit etre assigne a cette matiere.';
            }
        }

        return null;
    }
}
