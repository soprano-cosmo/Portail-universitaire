<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Classe;
use App\Models\Matiere;
use App\Models\Note;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NoteController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Note::with(['etudiant', 'professeur', 'matiere', 'classe', 'filiere'])
            ->where('professeur_id', $request->user()->id)
            ->latest('date_evaluation');

        if ($request->filled('etudiant_id')) {
            $query->where('etudiant_id', $request->integer('etudiant_id'));
        }

        if ($request->filled('matiere_id')) {
            $query->where('matiere_id', $request->integer('matiere_id'));
        }

        return response()->json($query->get());
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'etudiant_id' => ['nullable', 'exists:users,id'],
            'code_etudiant' => ['nullable', 'string', 'exists:users,code_utilisateur'],
            'matiere_id' => ['required', 'exists:matieres,id'],
            'classe_id' => ['required', 'exists:classes,id'],
            'niveau_licence' => ['required', 'integer', 'between:1,3'],
            'filiere_id' => ['required', 'exists:filieres,id'],
            'type_evaluation' => ['required', Rule::in(['devoir', 'interrogation', 'semestre'])],
            'libelle' => ['nullable', 'string', 'max:255'],
            'note_obtenue' => ['required', 'numeric', 'min:0'],
            'note_sur' => ['nullable', 'numeric', 'gt:0'],
            'date_evaluation' => ['required', 'date'],
            'commentaire' => ['nullable', 'string'],
        ]);

        if ($request->user()->role !== UserRole::PROFESSEUR) {
            return response()->json(['message' => 'Seul un professeur peut saisir des notes.'], 403);
        }

        $professeurId = $request->user()->id;
        $etudiant = null;
        if (! empty($validated['etudiant_id'])) {
            $etudiant = User::find($validated['etudiant_id']);
        } elseif (! empty($validated['code_etudiant'])) {
            $etudiant = User::where('code_utilisateur', $validated['code_etudiant'])->first();
        }
        if (! $etudiant || $etudiant->role !== UserRole::ETUDIANT) {
            return response()->json(['message' => 'Etudiant introuvable.'], 422);
        }
        $validated['etudiant_id'] = $etudiant->id;

        $matiere = Matiere::find($validated['matiere_id']);
        $classe = Classe::find($validated['classe_id']);
        if (! $matiere || ! $classe) {
            return response()->json(['message' => 'Matiere ou classe introuvable.'], 422);
        }

        if ($classe->filiere_id !== (int) $validated['filiere_id'] || $classe->niveau_licence !== (int) $validated['niveau_licence']) {
            return response()->json(['message' => 'Le contexte classe/filiere/niveau est invalide.'], 422);
        }
        if ($matiere->filiere_id !== (int) $validated['filiere_id'] || $matiere->niveau_licence !== (int) $validated['niveau_licence']) {
            return response()->json(['message' => 'La matiere ne correspond pas au contexte filiere/niveau.'], 422);
        }
        if ($etudiant->filiere_id !== (int) $validated['filiere_id'] || $etudiant->classe_id !== (int) $validated['classe_id'] || $etudiant->niveau_licence !== (int) $validated['niveau_licence']) {
            return response()->json(['message' => 'L etudiant ne correspond pas a la classe/filiere/niveau fournis.'], 422);
        }
        $affecte = $request->user()->affectationsProfesseur()
            ->where('matiere_id', $validated['matiere_id'])
            ->where('classe_id', $validated['classe_id'])
            ->exists();
        if (! $affecte) {
            return response()->json(['message' => 'Vous ne pouvez saisir que dans vos affectations matiere x classe.'], 403);
        }
        $etudiantInscrit = $matiere->etudiantsInscrits()->where('users.id', $validated['etudiant_id'])->exists();
        if (! $etudiantInscrit) {
            return response()->json(['message' => 'Cet etudiant n est pas inscrit a cette matiere.'], 422);
        }

        unset($validated['code_etudiant']);
        $validated['professeur_id'] = $professeurId;
        $note = Note::create($validated);

        return response()->json($note->load(['etudiant', 'professeur', 'matiere', 'classe', 'filiere']), 201);
    }

    public function show(Note $note): JsonResponse
    {
        if ($note->professeur_id !== request()->user()->id) {
            return response()->json(['message' => 'Acces refuse a cette note.'], 403);
        }

        return response()->json($note->load(['etudiant', 'professeur', 'matiere', 'classe', 'filiere']));
    }

    public function update(Request $request, Note $note): JsonResponse
    {
        $validated = $request->validate([
            'etudiant_id' => ['sometimes', 'exists:users,id'],
            'matiere_id' => ['sometimes', 'exists:matieres,id'],
            'classe_id' => ['sometimes', 'exists:classes,id'],
            'niveau_licence' => ['sometimes', 'integer', 'between:1,3'],
            'filiere_id' => ['sometimes', 'exists:filieres,id'],
            'type_evaluation' => ['sometimes', Rule::in(['devoir', 'interrogation', 'semestre'])],
            'libelle' => ['nullable', 'string', 'max:255'],
            'note_obtenue' => ['sometimes', 'numeric', 'min:0'],
            'note_sur' => ['sometimes', 'numeric', 'gt:0'],
            'date_evaluation' => ['sometimes', 'date'],
            'commentaire' => ['nullable', 'string'],
        ]);

        if ($note->professeur_id !== $request->user()->id) {
            return response()->json(['message' => 'Acces refuse a cette note.'], 403);
        }

        $note->update($validated);

        return response()->json($note->fresh()->load(['etudiant', 'professeur', 'matiere', 'classe', 'filiere']));
    }

    public function destroy(Note $note): JsonResponse
    {
        if ($note->professeur_id !== request()->user()->id) {
            return response()->json(['message' => 'Acces refuse a cette note.'], 403);
        }

        $note->delete();

        return response()->json(['message' => 'Note supprimee avec succes.']);
    }
}
