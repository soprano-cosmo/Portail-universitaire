<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('professeur_affectations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('professeur_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('matiere_id')->constrained('matieres')->cascadeOnDelete();
            $table->foreignId('classe_id')->constrained('classes')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['professeur_id', 'matiere_id', 'classe_id'], 'unique_prof_matiere_classe');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('professeur_affectations');
    }
};
