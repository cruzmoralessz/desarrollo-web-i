<?php

namespace App\Http\Controllers;

use App\Models\Pet;
use Illuminate\Http\Request;

class PetController extends Controller
{
    // El controlador pide al modelo las mascotas que cumplen las condiciones.
    public function index()
    {
        $pets = Pet::getPetsReadyForCheckup();

        return response()->json($pets);
    }

    // Registra una mascota y, si se reciben, relaciona sus etiquetas.
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'age' => 'required|integer|min:0',
            'breed' => 'required|string|max:255',
            'color' => 'required|string|max:255',
            'weight' => 'required|numeric|min:0',
            'gender' => 'required|in:Macho,Hembra',
            'is_vaccinated' => 'sometimes|boolean',
            'birth_date' => 'required|date',
            'microchip_number' => 'required|string|max:255|unique:pets,microchip_number',
            'user_id' => 'required|integer|exists:users,id',
            'tags' => 'sometimes|array',
            'tags.*' => 'integer|exists:tags,id',
        ]);

        $tagIds = $validated['tags'] ?? [];
        unset($validated['tags']);

        $pet = Pet::create($validated);

        if (!empty($tagIds)) {
            $pet->tags()->sync($tagIds);
        }

        return response()->json($pet->load(['owner', 'tags']), 201);
    }
}
