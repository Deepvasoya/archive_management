<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Folder;

class FolderController extends Controller
{
    public function index()
    {
        $query = Folder::with('category', 'exercice');

        $request = request();
        if ($request->has('exercice_id')) {
            $query->where('exercice_id', $request->exercice_id);
        }

        return response()->json($query->get());
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'exercice_id' => 'required|exists:exercises,id',
            'category_id' => 'required|exists:categories,id',
            'color' => 'required|string',
            'cabinet' => 'required|string',
            'classification_type' => 'required|string',
            'description' => 'nullable|string',
        ]);

        $folder = Folder::create($validatedData);

        $folderName =$folder->category->name;

        activity()
            ->performedOn($folder)
            ->causedBy(auth()->user())
            ->log("Dossier '{$folderName}' créé.");

        return response()->json($folder, 201);
    }

    public function update(Request $request, $id)
    {
        $folder = Folder::findOrFail($id);

        $validatedData = $request->validate([
            'exercice_id' => 'required|exists:exercises,id',
            'category_id' => 'required|exists:categories,id',
            'color' => 'required|string',
            'cabinet' => 'required|string',
            'classification_type' => 'required|string',
            'description' => 'nullable|string',
        ]);

        $folder->update($validatedData);

        $folderName = $folder->category->name;

        activity()
            ->performedOn($folder)
            ->causedBy(auth()->user())
            ->log("Dossier '{$folderName}' modifié.");

        return response()->json($folder);
    }

    public function destroy($id)
    {
        $folder = Folder::findOrFail($id);
        $folderName =$folder->category->name;
        $folder->delete();

        activity()
            ->causedBy(auth()->user())
            ->log("Dossier '{$folderName}' supprimé.");

        return response()->json(['message' => 'Folder deleted successfully']);
    }
}
