<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Presence extends Model
{
    use HasFactory;

    protected $fillable = [
        'seance_presence_id',
        'etudiant_id',
        'statut',
        'motif',
    ];

    public function seance(): BelongsTo
    {
        return $this->belongsTo(SeancePresence::class, 'seance_presence_id');
    }

    public function etudiant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'etudiant_id');
    }
}
