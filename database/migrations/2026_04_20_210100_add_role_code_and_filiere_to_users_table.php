<?php

use App\Enums\UserRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('code_utilisateur')->unique()->after('email');
            $table->string('role')->default(UserRole::ETUDIANT->value)->after('code_utilisateur');
            $table->foreignId('filiere_id')->nullable()->after('role')->constrained('filieres')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('filiere_id');
            $table->dropColumn(['role', 'code_utilisateur']);
        });
    }
};
