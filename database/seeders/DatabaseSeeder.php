<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            FiliereSeeder::class,
        ]);

        User::factory()->create([
            'name' => 'Admin SGPU',
            'email' => 'admin@sgpu.test',
            'code_utilisateur' => 'ADMIN001',
            'role' => UserRole::ADMINISTRATION->value,
        ]);
    }
}
