<?php

namespace Database\Seeders;

use App\Models\Filiere;
use Illuminate\Database\Seeder;

class FiliereSeeder extends Seeder
{
    public function run(): void
    {
        $filieres = [
            ['nom' => 'Droit', 'niveau_licence' => 1, 'est_specialisation' => false],
            ['nom' => 'Informatique de gestion', 'niveau_licence' => 1, 'est_specialisation' => false],
            ['nom' => 'Finance et Comptabilite', 'niveau_licence' => 1, 'est_specialisation' => false],
            ['nom' => 'Droit', 'niveau_licence' => 2, 'est_specialisation' => false],
            ['nom' => 'Informatique de gestion', 'niveau_licence' => 2, 'est_specialisation' => false],
            ['nom' => 'Finance et Comptabilite', 'niveau_licence' => 2, 'est_specialisation' => false],
            ['nom' => 'Developpement web', 'niveau_licence' => 3, 'est_specialisation' => true],
            ['nom' => 'Securite informatique', 'niveau_licence' => 3, 'est_specialisation' => true],
            ['nom' => 'Logistique et transport', 'niveau_licence' => 3, 'est_specialisation' => true],
            ['nom' => 'Ingenierie financiere', 'niveau_licence' => 3, 'est_specialisation' => true],
            ['nom' => 'Expert comptable', 'niveau_licence' => 3, 'est_specialisation' => true],
            ['nom' => 'Droit administration', 'niveau_licence' => 3, 'est_specialisation' => true],
            ['nom' => 'Droit public', 'niveau_licence' => 3, 'est_specialisation' => true],
        ];

        foreach ($filieres as $filiere) {
            Filiere::firstOrCreate([
                'nom' => $filiere['nom'],
                'niveau_licence' => $filiere['niveau_licence'],
            ], [
                'est_specialisation' => $filiere['est_specialisation'],
            ]);
        }
    }
}
