<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Classe;
use App\Models\Matiere;
use App\Models\ProfesseurAffectation;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Enum;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = User::query()->with(['filiere', 'classe', 'affectationsProfesseur.matiere', 'affectationsProfesseur.classe']);

        if ($request->filled('role')) {
            $query->where('role', $request->string('role'));
        }

        return response()->json($query->latest()->get());
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'code_utilisateur' => ['required', 'string', 'max:50', 'unique:users,code_utilisateur'],
            'role' => ['required', new Enum(UserRole::class)],
            'filiere_id' => ['nullable', 'exists:filieres,id'],
            'niveau_licence' => ['nullable', 'integer', 'between:1,3'],
            'classe_id' => ['nullable', 'exists:classes,id'],
            'password' => ['required', 'string', 'min:6'],
            'affectations' => ['nullable', 'array'],
            'affectations.*.matiere_id' => ['required_with:affectations', 'exists:matieres,id'],
            'affectations.*.classe_id' => ['required_with:affectations', 'exists:classes,id'],
        ]);

        $coherenceError = $this->validateAcademicCoherence($validated);

        if ($coherenceError) {
            return response()->json(['message' => $coherenceError], 422);
        }

        $user = User::create(collect($validated)->except('affectations')->all());
        $this->syncProfessorAffectations($user, $validated['affectations'] ?? []);

        return response()->json($user->load(['filiere', 'classe', 'affectationsProfesseur.matiere', 'affectationsProfesseur.classe']), 201);
    }

    public function show(User $user): JsonResponse
    {
        return response()->json($user->load(['filiere', 'classe', 'matieresEnseignees', 'annoncesPubliees', 'affectationsProfesseur.matiere', 'affectationsProfesseur.classe']));
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'code_utilisateur' => ['sometimes', 'string', 'max:50', 'unique:users,code_utilisateur,' . $user->id],
            'role' => ['sometimes', new Enum(UserRole::class)],
            'filiere_id' => ['nullable', 'exists:filieres,id'],
            'niveau_licence' => ['nullable', 'integer', 'between:1,3'],
            'classe_id' => ['nullable', 'exists:classes,id'],
            'password' => ['sometimes', 'string', 'min:6'],
            'affectations' => ['nullable', 'array'],
            'affectations.*.matiere_id' => ['required_with:affectations', 'exists:matieres,id'],
            'affectations.*.classe_id' => ['required_with:affectations', 'exists:classes,id'],
        ]);

        $payload = array_merge(
            [
                'role' => $user->role->value,
                'filiere_id' => $user->filiere_id,
                'niveau_licence' => $user->niveau_licence,
                'classe_id' => $user->classe_id,
                'affectations' => $user->affectationsProfesseur()->get(['matiere_id', 'classe_id'])->toArray(),
            ],
            $validated
        );

        $coherenceError = $this->validateAcademicCoherence($payload);

        if ($coherenceError) {
            return response()->json(['message' => $coherenceError], 422);
        }

        $user->update(collect($validated)->except('affectations')->all());
        if (array_key_exists('affectations', $validated) || $payload['role'] === UserRole::PROFESSEUR->value) {
            $this->syncProfessorAffectations($user, $payload['affectations'] ?? []);
        }

        return response()->json($user->fresh()->load(['filiere', 'classe', 'affectationsProfesseur.matiere', 'affectationsProfesseur.classe']));
    }

    public function destroy(User $user): JsonResponse
    {
        if ($user->role === UserRole::ADMINISTRATION) {
            $adminCount = User::where('role', UserRole::ADMINISTRATION->value)->count();

            if ($adminCount <= 1) {
                return response()->json(['message' => 'Impossible de supprimer le dernier administrateur.'], 422);
            }
        }

        $user->delete();

        return response()->json(['message' => 'Utilisateur supprime avec succes.']);
    }

    private function validateAcademicCoherence(array $data): ?string
    {
        $role = $data['role'];
        $filiereId = $data['filiere_id'] ?? null;
        $niveau = $data['niveau_licence'] ?? null;
        $classeId = $data['classe_id'] ?? null;
        $affectations = $data['affectations'] ?? [];

        if ($role === UserRole::ETUDIANT->value && (empty($filiereId) || empty($niveau) || empty($classeId))) {
            return 'Un etudiant doit avoir filiere, niveau et classe.';
        }

        if ($role === UserRole::ADMINISTRATION->value && (! empty($filiereId) || ! empty($niveau) || ! empty($classeId))) {
            return 'Un administrateur ne doit pas etre rattache a une filiere, un niveau ou une classe.';
        }

        if (in_array($role, [UserRole::ETUDIANT->value, UserRole::PROFESSEUR->value], true) && ! empty($classeId)) {
            $classe = Classe::find($classeId);
            if (! $classe) {
                return 'Classe introuvable.';
            }
            if (! empty($filiereId) && (int) $filiereId !== $classe->filiere_id) {
                return 'La filiere doit correspondre a la classe selectionnee.';
            }
            if (! empty($niveau) && (int) $niveau !== $classe->niveau_licence) {
                return 'Le niveau doit correspondre a la classe selectionnee.';
            }
        }

        if ($role === UserRole::PROFESSEUR->value) {
            if (empty($filiereId) || empty($niveau) || empty($classeId)) {
                return 'Un professeur doit avoir filiere, niveau et classe de reference.';
            }
            if (empty($affectations)) {
                return 'Un professeur doit avoir au moins une affectation matiere x classe.';
            }
            foreach ($affectations as $affectation) {
                $matiere = Matiere::find($affectation['matiere_id']);
                $classe = Classe::find($affectation['classe_id']);
                if (! $matiere || ! $classe) {
                    return 'Affectation invalide: matiere ou classe introuvable.';
                }
                if ($matiere->filiere_id !== $classe->filiere_id || $matiere->niveau_licence !== $classe->niveau_licence) {
                    return 'Chaque affectation doit respecter la coherence matiere/filiere/niveau/classe.';
                }
            }
        }

        return null;
    }

    private function syncProfessorAffectations(User $user, array $affectations): void
    {
        if ($user->role !== UserRole::PROFESSEUR) {
            $user->affectationsProfesseur()->delete();
            return;
        }

        $user->affectationsProfesseur()->delete();
        foreach ($affectations as $affectation) {
            ProfesseurAffectation::create([
                'professeur_id' => $user->id,
                'matiere_id' => $affectation['matiere_id'],
                'classe_id' => $affectation['classe_id'],
            ]);
        }

        $user->matieresEnseignees()->sync(array_values(array_unique(array_column($affectations, 'matiere_id'))));
    }
}
