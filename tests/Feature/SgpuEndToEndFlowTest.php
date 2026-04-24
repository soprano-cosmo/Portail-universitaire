<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Classe;
use App\Models\Filiere;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SgpuEndToEndFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_cycle_complet_admin_professeur_etudiant(): void
    {
        $filiere = Filiere::create([
            'nom' => 'Informatique de gestion',
            'niveau_licence' => 3,
            'est_specialisation' => true,
        ]);

        $admin = User::factory()->create([
            'role' => UserRole::ADMINISTRATION->value,
            'filiere_id' => null,
        ]);
        $classe = Classe::create([
            'nom' => 'L3-IG-A',
            'niveau_licence' => 3,
            'filiere_id' => $filiere->id,
        ]);

        Sanctum::actingAs($admin);

        $professeurResponse = $this->postJson('/api/utilisateurs', [
            'name' => 'Prof Web',
            'email' => 'prof.web@sgpu.test',
            'code_utilisateur' => 'PROF777',
            'role' => UserRole::PROFESSEUR->value,
            'filiere_id' => $filiere->id,
            'niveau_licence' => 3,
            'classe_id' => $classe->id,
            'affectations' => [],
            'password' => '123456',
        ]);
        $professeurResponse->assertStatus(422);

        $matiereTmp = $this->postJson('/api/matieres', [
            'nom' => 'Developpement Web',
            'code' => 'INF777',
            'niveau_licence' => 3,
            'filiere_id' => $filiere->id,
            'classe_id' => $classe->id,
            'professeur_ids' => [],
        ])->assertCreated();

        $matiereId = $matiereTmp->json('id');

        $professeurResponse = $this->postJson('/api/utilisateurs', [
            'name' => 'Prof Web',
            'email' => 'prof.web@sgpu.test',
            'code_utilisateur' => 'PROF777',
            'role' => UserRole::PROFESSEUR->value,
            'filiere_id' => $filiere->id,
            'niveau_licence' => 3,
            'classe_id' => $classe->id,
            'affectations' => [['matiere_id' => $matiereId, 'classe_id' => $classe->id]],
            'password' => '123456',
        ])->assertCreated();
        $professeurId = $professeurResponse->json('id');

        $etudiantResponse = $this->postJson('/api/utilisateurs', [
            'name' => 'Etudiant Web',
            'email' => 'etu.web@sgpu.test',
            'code_utilisateur' => 'ETU777',
            'role' => UserRole::ETUDIANT->value,
            'filiere_id' => $filiere->id,
            'niveau_licence' => 3,
            'classe_id' => $classe->id,
            'password' => '123456',
        ])->assertCreated();

        $etudiantId = $etudiantResponse->json('id');

        $this->putJson("/api/matieres/{$matiereId}", [
            'professeur_ids' => [$professeurId],
        ])->assertOk();

        $this->putJson("/api/matieres/{$matiereId}/inscriptions", [
            'etudiant_ids' => [$etudiantId],
        ])->assertOk();

        $this->postJson('/api/emplois-du-temps', [
            'filiere_id' => $filiere->id,
            'classe_id' => $classe->id,
            'matiere_id' => $matiereId,
            'professeur_id' => $professeurId,
            'jour' => 'Lundi',
            'heure_debut' => '08:00',
            'heure_fin' => '10:00',
            'salle' => 'A1',
        ])->assertCreated();

        $this->postJson('/api/annonces', [
            'titre' => 'Information SGPU',
            'description' => 'Cours maintenu cette semaine',
            'publie_le' => '2026-04-20 08:00:00',
            'publie_par' => $admin->id,
        ])->assertCreated();

        $professeur = User::findOrFail($professeurId);
        Sanctum::actingAs($professeur);

        $this->postJson('/api/notes', [
            'code_etudiant' => 'ETU777',
            'matiere_id' => $matiereId,
            'classe_id' => $classe->id,
            'niveau_licence' => 3,
            'filiere_id' => $filiere->id,
            'type_evaluation' => 'devoir',
            'libelle' => 'Devoir Laravel',
            'note_obtenue' => 16,
            'note_sur' => 20,
            'date_evaluation' => '2026-04-20',
        ])->assertCreated();

        $this->postJson('/api/contenus-cours', [
            'matiere_id' => $matiereId,
            'titre' => 'Chapitre API',
            'description' => 'Ressource de cours',
            'type_support' => 'pdf',
            'chemin_fichier' => 'cours/api.pdf',
            'publie_le' => '2026-04-20 11:00:00',
        ])->assertCreated();

        $seanceResponse = $this->postJson('/api/seances-presence', [
            'matiere_id' => $matiereId,
            'date_seance' => '2026-04-20',
            'semaine_code' => '2026-W17',
            'presences' => [
                [
                    'etudiant_id' => $etudiantId,
                    'statut' => 'present',
                ],
            ],
        ])->assertCreated();

        $seanceId = $seanceResponse->json('id');

        $this->putJson("/api/seances-presence/{$seanceId}/presences", [
            'presences' => [
                [
                    'etudiant_id' => $etudiantId,
                    'statut' => 'present',
                ],
            ],
        ])->assertOk();

        $etudiant = User::findOrFail($etudiantId);
        Sanctum::actingAs($etudiant);

        $this->getJson('/api/etudiant/notes')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.note_obtenue', 16);

        $this->getJson('/api/etudiant/emplois-du-temps')
            ->assertOk()
            ->assertJsonCount(1);

        $this->getJson('/api/etudiant/contenus-cours')
            ->assertOk()
            ->assertJsonCount(1);

        $this->getJson('/api/etudiant/presences')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.statut', 'present');

        $this->getJson('/api/etudiant/annonces')
            ->assertOk()
            ->assertJsonCount(1);
    }
}
