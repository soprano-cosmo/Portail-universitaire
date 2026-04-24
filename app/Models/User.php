<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'code_utilisateur',
        'role',
        'filiere_id',
        'niveau_licence',
        'classe_id',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    public function filiere(): BelongsTo
    {
        return $this->belongsTo(Filiere::class);
    }

    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }

    public function annoncesPubliees(): HasMany
    {
        return $this->hasMany(Annonce::class, 'publie_par');
    }

    public function matieresEnseignees(): BelongsToMany
    {
        return $this->belongsToMany(Matiere::class, 'matiere_professeur', 'professeur_id', 'matiere_id')
            ->withTimestamps();
    }

    public function matieresInscrites(): BelongsToMany
    {
        return $this->belongsToMany(Matiere::class, 'matiere_etudiant', 'etudiant_id', 'matiere_id')
            ->withTimestamps();
    }

    public function notesRecues(): HasMany
    {
        return $this->hasMany(Note::class, 'etudiant_id');
    }

    public function notesAttribuees(): HasMany
    {
        return $this->hasMany(Note::class, 'professeur_id');
    }

    public function contenusPublies(): HasMany
    {
        return $this->hasMany(ContenuCours::class, 'professeur_id');
    }

    public function seancesDirigees(): HasMany
    {
        return $this->hasMany(SeancePresence::class, 'professeur_id');
    }

    public function presences(): HasMany
    {
        return $this->hasMany(Presence::class, 'etudiant_id');
    }

    public function affectationsProfesseur(): HasMany
    {
        return $this->hasMany(ProfesseurAffectation::class, 'professeur_id');
    }
}
