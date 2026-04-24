<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('presences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seance_presence_id')->constrained('seances_presence')->cascadeOnDelete();
            $table->foreignId('etudiant_id')->constrained('users')->cascadeOnDelete();
            $table->string('statut', 20)->default('present'); // present, absent, retard
            $table->text('motif')->nullable();
            $table->timestamps();

            $table->unique(['seance_presence_id', 'etudiant_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presences');
    }
};
