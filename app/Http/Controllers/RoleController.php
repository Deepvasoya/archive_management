<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\Permission;
use App\Models\Setting;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::where('name', '!=', 'admin')->get();
        $permissions = Permission::all();

        return response()->json([
            'roles' => $roles,
            'permissions' => $permissions
        ]);
    }

    public function store(Request $request)
    {
        $settings = Setting::first();
        $lang = $settings ? $settings->language : 'fr';

        $messages = ($lang === 'fr')
            ? ['name.unique' => "Ce nom de rôle existe déjà."]
            : ['name.unique' => "This role name is already taken."];

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:roles',
            'permissions' => 'nullable|array',
            'permissions.*' => 'in:' . implode(',', Permission::all()),
        ], $messages);

        $role = Role::create([
            'name' => $validated['name'],
            'permissions' => $validated['permissions'] ?? [],
        ]);

        activity()
            ->performedOn($role)
            ->causedBy(auth()->user())
            ->log("Rôle '{$role->name}' créé.");

        return response()->json(['message' => 'Role created successfully', 'role' => $role], 201);
    }

    public function update(Request $request, $id)
    {
        $role = Role::findOrFail($id);

        $settings = Setting::first();
        $lang = $settings ? $settings->language : 'fr';

        $messages = ($lang === 'fr')
            ? ['name.unique' => "Ce nom de rôle existe déjà."]
            : ['name.unique' => "This role name is already taken."];

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:roles,name,' . $id,
            'permissions' => 'nullable|array',
            'permissions.*' => 'in:' . implode(',', Permission::all()),
        ], $messages);

        $role->update([
            'name' => $validated['name'],
            'permissions' => $validated['permissions'] ?? [],
        ]);

        activity()
            ->performedOn($role)
            ->causedBy(auth()->user())
            ->log("Rôle '{$role->name}' mis à jour.");

        return response()->json(['message' => 'Role updated successfully', 'role' => $role]);
    }

    public function destroy($id)
    {
        $role = Role::findOrFail($id);
        $roleName = $role->name;
        $role->delete();

        activity()
            ->causedBy(auth()->user())
            ->log("Rôle '{$roleName}' supprimé.");

        return response()->json(['message' => 'Rôle supprimé avec succès']);
    }
}
