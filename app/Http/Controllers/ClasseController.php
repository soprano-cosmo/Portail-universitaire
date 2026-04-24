<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClasseController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Classe::with('filiere')->latest()->get());
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nom' => ['required', 'string', 'max:80'],
            'niveau_licence' => ['required', 'integer', 'between:1,3'],
            'filiere_id' => ['required', 'exists:filieres,id'],
        ]);

        $classe = Classe::create($validated);

        return response()->json($classe->load('filiere'), 201);
    }
}
