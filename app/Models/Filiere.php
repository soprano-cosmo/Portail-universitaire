<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Filiere extends Model
{
    use HasFactory;

    protected $fillable = [
        'nom',
        'niveau_licence',
        'est_specialisation',
    ];

    public function utilisateurs(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function matieres(): HasMany
    {
        return $this->hasMany(Matiere::class);
    }

    public function emploisDuTemps(): HasMany
    {
        return $this->hasMany(EmploiDuTemps::class);
    }

    public function classes(): HasMany
    {
        return $this->hasMany(Classe::class);
    }
}
