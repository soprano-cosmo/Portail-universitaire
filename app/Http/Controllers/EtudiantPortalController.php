<?php

namespace App\Http\Controllers;

use App\Models\Annonce;
use App\Models\ContenuCours;
use App\Models\EmploiDuTemps;
use App\Models\Note;
use App\Models\Presence;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EtudiantPortalController extends Controller
{
    public function profil(Request $request): JsonResponse
    {
        return response()->json(
            $request->user()?->load(['filiere', 'classe', 'matieresInscrites'])
        );
    }

    public function notes(Request $request): JsonResponse
    {
        return response()->json(
            Note::with(['matiere', 'professeur'])
                ->where('etudiant_id', $request->user()->id)
                ->latest('date_evaluation')
                ->get()
        );
    }

    public function emploisDuTemps(Request $request): JsonResponse
    {
        $filiereId = $request->user()->filiere_id;
        $classeId = $request->user()->classe_id;

        return response()->json(
            EmploiDuTemps::with(['filiere', 'classe', 'matiere', 'professeur'])
                ->where('filiere_id', $filiereId)
                ->where('classe_id', $classeId)
                ->orderBy('jour')
                ->orderBy('heure_debut')
                ->get()
        );
    }

    public function contenusCours(Request $request): JsonResponse
    {
        $matiereIds = $request->user()->matieresInscrites()->pluck('matieres.id');

        return response()->json(
            ContenuCours::with(['matiere', 'professeur'])
                ->whereIn('matiere_id', $matiereIds)
                ->latest('publie_le')
                ->get()
        );
    }

    public function presences(Request $request): JsonResponse
    {
        return response()->json(
            Presence::with(['seance.matiere', 'seance.professeur'])
                ->where('etudiant_id', $request->user()->id)
                ->latest()
                ->get()
        );
    }

    public function annonces(): JsonResponse
    {
        return response()->json(
            Annonce::with('auteur')->latest('publie_le')->get()
        );
    }
}
