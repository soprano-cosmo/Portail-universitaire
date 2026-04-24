<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('matieres', function (Blueprint $table) {
            $table->foreignId('classe_id')->nullable()->after('filiere_id')->constrained('classes')->nullOnDelete();
        });

        Schema::table('notes', function (Blueprint $table) {
            $table->foreignId('classe_id')->nullable()->after('matiere_id')->constrained('classes')->nullOnDelete();
            $table->unsignedTinyInteger('niveau_licence')->nullable()->after('classe_id');
            $table->foreignId('filiere_id')->nullable()->after('niveau_licence')->constrained('filieres')->nullOnDelete();
        });

        Schema::table('emploi_du_temps', function (Blueprint $table) {
            $table->foreignId('classe_id')->nullable()->after('filiere_id')->constrained('classes')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('emploi_du_temps', function (Blueprint $table) {
            $table->dropConstrainedForeignId('classe_id');
        });

        Schema::table('notes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('filiere_id');
            $table->dropColumn('niveau_licence');
            $table->dropConstrainedForeignId('classe_id');
        });

        Schema::table('matieres', function (Blueprint $table) {
            $table->dropConstrainedForeignId('classe_id');
        });
    }
};
