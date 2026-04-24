<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classes', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->unsignedTinyInteger('niveau_licence');
            $table->foreignId('filiere_id')->constrained('filieres')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['nom', 'niveau_licence', 'filiere_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('classes');
    }
};
