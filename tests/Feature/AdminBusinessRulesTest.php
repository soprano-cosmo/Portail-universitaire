<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Classe;
use App\Models\Filiere;
use App\Models\Matiere;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminBusinessRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_ne_peut_pas_creer_etudiant_sans_filiere(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::ADMINISTRATION->value,
            'filiere_id' => null,
        ]);
        $classe = Classe::create([
            'nom' => 'L2-A',
            'niveau_licence' => 2,
            'filiere_id' => Filiere::create([
                'nom' => 'Informatique de gestion',
                'niveau_licence' => 2,
                'est_specialisation' => false,
            ])->id,
        ]);

        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/utilisateurs', [
            'name' => 'Etudiant Sans Filiere',
            'email' => 'etu.sans.filiere@sgpu.test',
            'code_utilisateur' => 'ETU999',
            'role' => UserRole::ETUDIANT->value,
            'classe_id' => $classe->id,
            'niveau_licence' => 2,
            'password' => '123456',
        ]);

        $response->assertStatus(422);
    }

    public function test_admin_ne_peut_pas_affecter_non_professeur_a_matiere(): void
    {
        $filiere = Filiere::create([
            'nom' => 'Informatique de gestion',
            'niveau_licence' => 2,
            'est_specialisation' => false,
        ]);
        $admin = User::factory()->create([
            'role' => UserRole::ADMINISTRATION->value,
            'filiere_id' => null,
        ]);
        $classe = Classe::create([
            'nom' => 'L2-B',
            'niveau_licence' => 2,
            'filiere_id' => $filiere->id,
        ]);
        $etudiant = User::factory()->create([
            'role' => UserRole::ETUDIANT->value,
            'filiere_id' => $filiere->id,
            'niveau_licence' => 2,
            'classe_id' => $classe->id,
        ]);

        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/matieres', [
            'nom' => 'Algorithme',
            'code' => 'INF201',
            'niveau_licence' => 2,
            'filiere_id' => $filiere->id,
            'classe_id' => $classe->id,
            'professeur_ids' => [$etudiant->id],
        ]);

        $response->assertStatus(422);
    }

    public function test_admin_ne_peut_pas_inscrire_etudiant_hors_filiere_dans_matiere(): void
    {
        $filiereA = Filiere::create([
            'nom' => 'Finance et Comptabilite',
            'niveau_licence' => 2,
            'est_specialisation' => false,
        ]);
        $filiereB = Filiere::create([
            'nom' => 'Droit',
            'niveau_licence' => 2,
            'est_specialisation' => false,
        ]);

        $admin = User::factory()->create([
            'role' => UserRole::ADMINISTRATION->value,
            'filiere_id' => null,
        ]);
        $classeA = Classe::create(['nom' => 'L2-A', 'niveau_licence' => 2, 'filiere_id' => $filiereA->id]);
        $classeB = Classe::create(['nom' => 'L2-B', 'niveau_licence' => 2, 'filiere_id' => $filiereB->id]);
        $professeur = User::factory()->create([
            'role' => UserRole::PROFESSEUR->value,
            'filiere_id' => $filiereA->id,
            'niveau_licence' => 2,
            'classe_id' => $classeA->id,
        ]);
        $etudiant = User::factory()->create([
            'role' => UserRole::ETUDIANT->value,
            'filiere_id' => $filiereB->id,
            'niveau_licence' => 2,
            'classe_id' => $classeB->id,
        ]);

        $matiere = Matiere::create([
            'nom' => 'Comptabilite generale',
            'code' => 'FIN202',
            'niveau_licence' => 2,
            'filiere_id' => $filiereA->id,
            'classe_id' => $classeA->id,
        ]);
        $matiere->professeurs()->attach($professeur->id);

        Sanctum::actingAs($admin);

        $response = $this->putJson("/api/matieres/{$matiere->id}/inscriptions", [
            'etudiant_ids' => [$etudiant->id],
        ]);

        $response->assertStatus(422);
    }

    public function test_admin_ne_peut_pas_creer_emploi_du_temps_avec_prof_non_assigne(): void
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
        $classe = Classe::create(['nom' => 'L3-A', 'niveau_licence' => 3, 'filiere_id' => $filiere->id]);
        $professeur = User::factory()->create([
            'role' => UserRole::PROFESSEUR->value,
            'filiere_id' => $filiere->id,
            'niveau_licence' => 3,
            'classe_id' => $classe->id,
        ]);

        $matiere = Matiere::create([
            'nom' => 'Developpement Web Avance',
            'code' => 'INF310',
            'niveau_licence' => 3,
            'filiere_id' => $filiere->id,
            'classe_id' => $classe->id,
        ]);

        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/emplois-du-temps', [
            'filiere_id' => $filiere->id,
            'classe_id' => $classe->id,
            'matiere_id' => $matiere->id,
            'professeur_id' => $professeur->id,
            'jour' => 'Lundi',
            'heure_debut' => '08:00',
            'heure_fin' => '10:00',
        ]);

        $response->assertStatus(422);
    }
}
