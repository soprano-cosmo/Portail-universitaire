<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Classe;
use App\Models\Filiere;
use App\Models\Matiere;
use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfessorBusinessRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_professeur_ne_peut_pas_noter_une_matiere_non_enseignee(): void
    {
        $filiere = Filiere::create([
            'nom' => 'Informatique de gestion',
            'niveau_licence' => 3,
            'est_specialisation' => true,
        ]);

        $classe = Classe::create(['nom' => 'L3-A', 'niveau_licence' => 3, 'filiere_id' => $filiere->id]);
        $professeur = User::factory()->create(['role' => UserRole::PROFESSEUR->value, 'filiere_id' => $filiere->id, 'niveau_licence' => 3, 'classe_id' => $classe->id]);
        $etudiant = User::factory()->create(['role' => UserRole::ETUDIANT->value, 'filiere_id' => $filiere->id, 'niveau_licence' => 3, 'classe_id' => $classe->id]);
        $matiere = Matiere::create([
            'nom' => 'Securite reseau',
            'code' => 'INF401',
            'niveau_licence' => 3,
            'filiere_id' => $filiere->id,
            'classe_id' => $classe->id,
        ]);

        Sanctum::actingAs($professeur);

        $response = $this->postJson('/api/notes', [
            'code_etudiant' => $etudiant->code_utilisateur,
            'matiere_id' => $matiere->id,
            'classe_id' => $classe->id,
            'niveau_licence' => 3,
            'filiere_id' => $filiere->id,
            'type_evaluation' => 'devoir',
            'note_obtenue' => 14,
            'note_sur' => 20,
            'date_evaluation' => '2026-04-20',
        ]);

        $response->assertStatus(403);
    }

    public function test_professeur_ne_peut_pas_marquer_presence_etudiant_non_inscrit(): void
    {
        $filiere = Filiere::create([
            'nom' => 'Finance et Comptabilite',
            'niveau_licence' => 3,
            'est_specialisation' => true,
        ]);

        $classe = Classe::create(['nom' => 'L3-F', 'niveau_licence' => 3, 'filiere_id' => $filiere->id]);
        $professeur = User::factory()->create(['role' => UserRole::PROFESSEUR->value, 'filiere_id' => $filiere->id, 'niveau_licence' => 3, 'classe_id' => $classe->id]);
        $etudiant = User::factory()->create(['role' => UserRole::ETUDIANT->value, 'filiere_id' => $filiere->id, 'niveau_licence' => 3, 'classe_id' => $classe->id]);
        $matiere = Matiere::create([
            'nom' => 'Ingenierie financiere',
            'code' => 'FIN301',
            'niveau_licence' => 3,
            'filiere_id' => $filiere->id,
            'classe_id' => $classe->id,
        ]);

        $matiere->professeurs()->attach($professeur->id);

        Sanctum::actingAs($professeur);

        $response = $this->postJson('/api/seances-presence', [
            'matiere_id' => $matiere->id,
            'date_seance' => '2026-04-20',
            'semaine_code' => '2026-W17',
            'presences' => [
                [
                    'etudiant_id' => $etudiant->id,
                    'statut' => 'present',
                ],
            ],
        ]);

        $response->assertStatus(422);
    }

    public function test_professeur_ne_voit_que_ses_propres_notes(): void
    {
        $filiere = Filiere::create([
            'nom' => 'Droit',
            'niveau_licence' => 3,
            'est_specialisation' => true,
        ]);

        $classe = Classe::create(['nom' => 'L3-D', 'niveau_licence' => 3, 'filiere_id' => $filiere->id]);
        $professeurA = User::factory()->create(['role' => UserRole::PROFESSEUR->value, 'filiere_id' => $filiere->id, 'niveau_licence' => 3, 'classe_id' => $classe->id]);
        $professeurB = User::factory()->create(['role' => UserRole::PROFESSEUR->value, 'filiere_id' => $filiere->id, 'niveau_licence' => 3, 'classe_id' => $classe->id]);
        $etudiant = User::factory()->create(['role' => UserRole::ETUDIANT->value, 'filiere_id' => $filiere->id, 'niveau_licence' => 3, 'classe_id' => $classe->id]);

        $matiereA = Matiere::create([
            'nom' => 'Droit public',
            'code' => 'DRT301',
            'niveau_licence' => 3,
            'filiere_id' => $filiere->id,
            'classe_id' => $classe->id,
        ]);
        $matiereB = Matiere::create([
            'nom' => 'Droit administratif',
            'code' => 'DRT302',
            'niveau_licence' => 3,
            'filiere_id' => $filiere->id,
            'classe_id' => $classe->id,
        ]);

        $matiereA->professeurs()->attach($professeurA->id);
        $matiereB->professeurs()->attach($professeurB->id);
        $matiereA->etudiantsInscrits()->attach($etudiant->id);
        $matiereB->etudiantsInscrits()->attach($etudiant->id);

        Note::create([
            'etudiant_id' => $etudiant->id,
            'matiere_id' => $matiereA->id,
            'classe_id' => $classe->id,
            'niveau_licence' => 3,
            'filiere_id' => $filiere->id,
            'professeur_id' => $professeurA->id,
            'type_evaluation' => 'devoir',
            'note_obtenue' => 15,
            'note_sur' => 20,
            'date_evaluation' => '2026-04-20',
        ]);
        Note::create([
            'etudiant_id' => $etudiant->id,
            'matiere_id' => $matiereB->id,
            'classe_id' => $classe->id,
            'niveau_licence' => 3,
            'filiere_id' => $filiere->id,
            'professeur_id' => $professeurB->id,
            'type_evaluation' => 'devoir',
            'note_obtenue' => 12,
            'note_sur' => 20,
            'date_evaluation' => '2026-04-20',
        ]);

        Sanctum::actingAs($professeurA);

        $response = $this->getJson('/api/notes');

        $response->assertOk();
        $response->assertJsonCount(1);
        $response->assertJsonPath('0.professeur_id', $professeurA->id);
    }
}
