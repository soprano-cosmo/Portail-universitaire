<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SeancePresence extends Model
{
    use HasFactory;

    protected $table = 'seances_presence';

    protected $fillable = [
        'matiere_id',
        'professeur_id',
        'date_seance',
        'semaine_code',
    ];

    protected $casts = [
        'date_seance' => 'date',
    ];

    public function matiere(): BelongsTo
    {
        return $this->belongsTo(Matiere::class);
    }

    public function professeur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'professeur_id');
    }

    public function presences(): HasMany
    {
        return $this->hasMany(Presence::class, 'seance_presence_id');
    }
}
