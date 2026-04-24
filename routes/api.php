<?php

use App\Http\Controllers\AnnonceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContenuCoursController;
use App\Http\Controllers\ClasseController;
use App\Http\Controllers\EmploiDuTempsController;
use App\Http\Controllers\EtudiantPortalController;
use App\Http\Controllers\FiliereController;
use App\Http\Controllers\InscriptionMatiereController;
use App\Http\Controllers\MatiereController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\SeancePresenceController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::post('auth/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('auth/me', [AuthController::class, 'me']);
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::post('auth/logout-all', [AuthController::class, 'logoutAll']);

    Route::middleware('role:administration')->group(function () {
        Route::apiResource('utilisateurs', UserController::class);
        Route::apiResource('filieres', FiliereController::class);
        Route::get('classes', [ClasseController::class, 'index']);
        Route::post('classes', [ClasseController::class, 'store']);
        Route::apiResource('matieres', MatiereController::class);
        Route::apiResource('emplois-du-temps', EmploiDuTempsController::class);
        Route::apiResource('annonces', AnnonceController::class);
        Route::put('matieres/{matiere}/inscriptions', [InscriptionMatiereController::class, 'syncEtudiants']);
        Route::delete('presences/renouveler-semaine', [SeancePresenceController::class, 'renouvelerSemaine']);
    });

    Route::middleware('role:professeur')->group(function () {
        Route::apiResource('notes', NoteController::class);
        Route::apiResource('contenus-cours', ContenuCoursController::class);
        Route::apiResource('seances-presence', SeancePresenceController::class);
        Route::put('seances-presence/{seancePresence}/presences', [SeancePresenceController::class, 'upsertPresences']);
    });

    Route::middleware('role:etudiant')->prefix('etudiant')->group(function () {
        Route::get('profil', [EtudiantPortalController::class, 'profil']);
        Route::get('notes', [EtudiantPortalController::class, 'notes']);
        Route::get('emplois-du-temps', [EtudiantPortalController::class, 'emploisDuTemps']);
        Route::get('contenus-cours', [EtudiantPortalController::class, 'contenusCours']);
        Route::get('presences', [EtudiantPortalController::class, 'presences']);
        Route::get('annonces', [EtudiantPortalController::class, 'annonces']);
    });
});
