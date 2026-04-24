<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Matiere extends Model
{
    use HasFactory;

    protected $fillable = [
        'nom',
        'code',
        'niveau_licence',
        'filiere_id',
        'classe_id',
    ];

    public function filiere(): BelongsTo
    {
        return $this->belongsTo(Filiere::class);
    }

    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }

    public function professeurs(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'matiere_professeur', 'matiere_id', 'professeur_id')
            ->withTimestamps();
    }

    public function etudiantsInscrits(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'matiere_etudiant', 'matiere_id', 'etudiant_id')
            ->withTimestamps();
    }

    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    public function contenusCours(): HasMany
    {
        return $this->hasMany(ContenuCours::class);
    }

    public function seancesPresence(): HasMany
    {
        return $this->hasMany(SeancePresence::class);
    }

    public function affectationsProfesseurs(): HasMany
    {
        return $this->hasMany(ProfesseurAffectation::class);
    }
}
