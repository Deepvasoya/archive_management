<?php

namespace App\Http\Controllers;

use App\Models\Exercise;
use Illuminate\Http\Request;

class ExerciseController extends Controller
{
    public function index()
    {
        return Exercise::all();
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'year' => 'required|unique:exercises,year',
            'description' => 'nullable|string'
        ]);

        $exercice = Exercise::create($validated);

        activity()
            ->performedOn($exercice)
            ->causedBy(auth()->user())
            ->log("Exercice pour l'année {$exercice->year} créé.");

        return response()->json($exercice, 201);
    }

    public function update(Request $request, $id)
    {
        $exercice = Exercise::findOrFail($id);

        $validated = $request->validate([
            'year' => 'required|unique:exercises,year,' . $id,
            'description' => 'nullable|string',
            'active' => 'required|boolean'
        ]);

        $exercice->update($validated);

        activity()
            ->performedOn($exercice)
            ->causedBy(auth()->user())
            ->log("Exercice pour l'année {$exercice->year} modifié.");

        return response()->json(['message' => 'Exercise updated successfully', 'data' => $exercice]);
    }

    public function destroy($id)
    {
        $exercice = Exercise::findOrFail($id);
        $year = $exercice->year;
        $exercice->delete();

        activity()
            ->causedBy(auth()->user())
            ->log("Exercice pour l'année {$year} supprimé.");

        return response()->json(['message' => 'Exercise deleted successfully']);
    }
}
