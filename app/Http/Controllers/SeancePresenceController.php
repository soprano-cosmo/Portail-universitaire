<?php

namespace App\Http\Controllers;

use App\Models\Presence;
use App\Models\SeancePresence;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SeancePresenceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = SeancePresence::with(['matiere', 'professeur', 'presences.etudiant'])
            ->where('professeur_id', $request->user()->id)
            ->latest('date_seance');

        if ($request->filled('semaine_code')) {
            $query->where('semaine_code', $request->string('semaine_code'));
        }

        return response()->json($query->get());
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'matiere_id' => ['required', 'exists:matieres,id'],
            'date_seance' => ['required', 'date'],
            'semaine_code' => ['required', 'string', 'max:20'],
            'presences' => ['nullable', 'array'],
            'presences.*.etudiant_id' => ['required', 'exists:users,id'],
            'presences.*.statut' => ['required', Rule::in(['present', 'absent', 'retard'])],
            'presences.*.motif' => ['nullable', 'string'],
        ]);

        $professeurId = $request->user()->id;
        $enseigneMatiere = $request->user()->matieresEnseignees()
            ->where('matieres.id', $validated['matiere_id'])
            ->exists();

        if (! $enseigneMatiere) {
            return response()->json(['message' => 'Vous ne pouvez gerer la presence que de vos matieres.'], 403);
        }

        $validated['professeur_id'] = $professeurId;
        $seance = SeancePresence::create($validated);

        if (! empty($validated['presences'])) {
            foreach ($validated['presences'] as $presence) {
                $etudiantInscrit = $seance->matiere->etudiantsInscrits()
                    ->where('users.id', $presence['etudiant_id'])
                    ->exists();

                if (! $etudiantInscrit) {
                    return response()->json(['message' => 'Un etudiant fourni n est pas inscrit a la matiere.'], 422);
                }

                $seance->presences()->create($presence);
            }
        }

        return response()->json($seance->load(['matiere', 'professeur', 'presences.etudiant']), 201);
    }

    public function show(SeancePresence $seancePresence): JsonResponse
    {
        if ($seancePresence->professeur_id !== request()->user()->id) {
            return response()->json(['message' => 'Acces refuse a cette seance.'], 403);
        }

        return response()->json($seancePresence->load(['matiere', 'professeur', 'presences.etudiant']));
    }

    public function update(Request $request, SeancePresence $seancePresence): JsonResponse
    {
        $validated = $request->validate([
            'matiere_id' => ['sometimes', 'exists:matieres,id'],
            'date_seance' => ['sometimes', 'date'],
            'semaine_code' => ['sometimes', 'string', 'max:20'],
        ]);

        if ($seancePresence->professeur_id !== $request->user()->id) {
            return response()->json(['message' => 'Acces refuse a cette seance.'], 403);
        }

        if (isset($validated['matiere_id'])) {
            $enseigneMatiere = $request->user()->matieresEnseignees()
                ->where('matieres.id', $validated['matiere_id'])
                ->exists();

            if (! $enseigneMatiere) {
                return response()->json(['message' => 'Vous ne pouvez gerer la presence que de vos matieres.'], 403);
            }
        }

        $seancePresence->update($validated);

        return response()->json($seancePresence->fresh()->load(['matiere', 'professeur', 'presences.etudiant']));
    }

    public function destroy(SeancePresence $seancePresence): JsonResponse
    {
        if ($seancePresence->professeur_id !== request()->user()->id) {
            return response()->json(['message' => 'Acces refuse a cette seance.'], 403);
        }

        $seancePresence->delete();

        return response()->json(['message' => 'Seance de presence supprimee avec succes.']);
    }

    public function upsertPresences(Request $request, SeancePresence $seancePresence): JsonResponse
    {
        if ($seancePresence->professeur_id !== $request->user()->id) {
            return response()->json(['message' => 'Acces refuse a cette seance.'], 403);
        }

        $validated = $request->validate([
            'presences' => ['required', 'array'],
            'presences.*.etudiant_id' => ['required', 'exists:users,id'],
            'presences.*.statut' => ['required', Rule::in(['present', 'absent', 'retard'])],
            'presences.*.motif' => ['nullable', 'string'],
        ]);

        foreach ($validated['presences'] as $presenceData) {
            $etudiantInscrit = $seancePresence->matiere->etudiantsInscrits()
                ->where('users.id', $presenceData['etudiant_id'])
                ->exists();

            if (! $etudiantInscrit) {
                return response()->json(['message' => 'Un etudiant fourni n est pas inscrit a la matiere.'], 422);
            }

            Presence::updateOrCreate(
                [
                    'seance_presence_id' => $seancePresence->id,
                    'etudiant_id' => $presenceData['etudiant_id'],
                ],
                [
                    'statut' => $presenceData['statut'],
                    'motif' => $presenceData['motif'] ?? null,
                ]
            );
        }

        return response()->json($seancePresence->fresh()->load(['matiere', 'professeur', 'presences.etudiant']));
    }

    public function renouvelerSemaine(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ancienne_semaine_code' => ['required', 'string', 'max:20'],
        ]);

        SeancePresence::where('semaine_code', $validated['ancienne_semaine_code'])->delete();

        return response()->json(['message' => 'Liste de presence hebdomadaire renouvelee avec succes.']);
    }
}
