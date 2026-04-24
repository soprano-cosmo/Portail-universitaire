<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContenuCours extends Model
{
    use HasFactory;

    protected $table = 'contenus_cours';

    protected $fillable = [
        'matiere_id',
        'professeur_id',
        'titre',
        'description',
        'type_support',
        'chemin_fichier',
        'url_video',
        'publie_le',
    ];

    protected $casts = [
        'publie_le' => 'datetime',
    ];

    public function matiere(): BelongsTo
    {
        return $this->belongsTo(Matiere::class);
    }

    public function professeur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'professeur_id');
    }
}
