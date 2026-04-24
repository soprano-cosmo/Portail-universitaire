<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('filieres', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->unsignedTinyInteger('niveau_licence');
            $table->boolean('est_specialisation')->default(false);
            $table->timestamps();

            $table->unique(['nom', 'niveau_licence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('filieres');
    }
};
