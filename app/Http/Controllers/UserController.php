<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    /**
     * Get all users.
     */
    public function index()
    {
        $authUser = auth()->user();

        $query = User::with('role')->whereHas('role', function ($q) {
            $q->where('name', '!=', 'admin');
        });

        if ($authUser->role->name !== 'admin') {
            $query->where('id', '!=', $authUser->id);
        }

        $users = $query->get();

        return response()->json($users);
    }

    /**
     * Store a new user.
     */
    public function store(Request $request)
    {
        $settings = Setting::first();

        $rules = [
            'name'        => 'required|string|max:255',
            'email'       => 'required|string|email|unique:users,email',
            'password'    => 'required|string|min:6',
            'sex'         => 'required|in:male,female',
            'address'     => 'nullable|string',
            'phone_number'=> 'nullable|string',
            'role_id'     => 'required|exists:roles,id',
        ];

        if ($settings && $settings->language === 'fr') {
            $messages = [
                'email.unique' => "Cet email est déjà utilisé.",
            ];
        } else {
            $messages = [
                'email.unique' => "This email is already taken.",
            ];
        }

        $validated = $request->validate($rules, $messages);

        $hashedPassword = Hash::make($validated['password']);

        $user = User::create([
            'name'          => $validated['name'],
            'email'         => $validated['email'],
            'password'      => $hashedPassword,
            'first_password'=> $hashedPassword,
            'sex'           => $validated['sex'],
            'address'       => $validated['address'] ?? null,
            'phone_number'  => $validated['phone_number'] ?? null,
            'role_id'       => $validated['role_id'],
        ]);

        $user->load('role');

        activity()
            ->performedOn($user)
            ->causedBy(auth()->user())
            ->log("Utilisateur '{$user->name}' créé");

        return response()->json([
            'message' => 'Utilisateur créé avec succès!',
            'user'    => $user,
        ], 201);
    }

    /**
     * Update a user.
     */
    public function update(Request $request, User $user)
    {
        $settings = Setting::first();

        $rules = [
            'name'        => 'required|string|max:255',
            'email'       => 'required|string|email|unique:users,email,' . $user->id,
            'sex'         => 'required|in:male,female',
            'address'     => 'nullable|string',
            'phone_number'=> 'nullable|string',
            'role_id'     => 'required|exists:roles,id',
        ];

        if ($settings && $settings->language === 'fr') {
            $messages = [
                'email.unique' => "Cet email est déjà utilisé.",
            ];
        } else {
            $messages = [
                'email.unique' => "This email is already taken.",
            ];
        }

        $validated = $request->validate($rules, $messages);

        $user->update($validated);

        $user->load('role');

        activity()
            ->performedOn($user)
            ->causedBy(auth()->user())
            ->log("Utilisateur '{$user->name}' modifié");

        return response()->json([
            'message' => 'Utilisateur mis à jour avec succès!',
            'user'    => $user,
        ]);
    }

    /**
     * Delete a user.
     */
    public function destroy(User $user)
    {
        $currentUser = auth()->user();
        $userName = $user->name;
        $user->delete();

        activity()
            ->causedBy($currentUser)
            ->log("Utilisateur '{$userName}' supprimé");

        return response()->json(['message' => 'Utilisateur supprimé avec succès']);
    }

    public function resetPassword(User $user)
    {
        $user->password = $user->first_password;
        $user->save();

        activity()
            ->performedOn($user)
            ->causedBy(auth()->user())
            ->log("Mot de passe de l'utilisateur '{$user->name}' réinitialisé");

        return response()->json([
            'message' => 'Le mot de passe a été réinitialisé avec succès!'
        ]);
    }

    /**
     * Update the profile of the authenticated user.
     */
    public function updateProfile(Request $request)
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json(['message' => 'Utilisateur non authentifié.'], 401);
        }

        $rules = [
            'name'         => 'required|string',
            'email'        => 'required|email|unique:users,email,' . $user->id,
            'sex'          => 'required|string',
            'address'      => 'required|string',
            'phone_number' => 'required|string',
            'current_password' => 'nullable|string',
            'new_password'     => 'nullable|string|min:6|confirmed'
        ];

        $settings = Setting::first();
        $lang = $settings ? $settings->language : 'fr';

        if ($lang === 'fr') {
            $messages = [
                'email.unique' => "Cet email est déjà utilisé.",
                'new_password.min'        => "Le nouveau mot de passe doit comporter au moins 6 caractères.",
                'new_password.confirmed'  => "La confirmation du nouveau mot de passe ne correspond pas."
            ];
        } else {
            $messages = [
                'email.unique' => "This email is already taken.",
                'new_password.min'        => "The new password must be at least 6 characters.",
                'new_password.confirmed'  => "The new password confirmation does not match."
            ];
        }

        $validated = $request->validate($rules, $messages);

        activity()->disableLogging();

        $user->name         = $validated['name'];
        $user->email        = $validated['email'];
        $user->sex          = $validated['sex'];
        $user->address      = $validated['address'];
        $user->phone_number = $validated['phone_number'];

        if (!empty($validated['new_password'])) {
            if (!Hash::check($validated['current_password'], $user->password)) {
                throw ValidationException::withMessages([
                    'current_password' => [($lang === 'fr')
                        ? "Le mot de passe actuel est incorrect."
                        : "The current password is incorrect."]
                ]);
            }
            $user->password = bcrypt($validated['new_password']);
        }

        $user->load('role');

        activity()->enableLogging();

        activity()
            ->performedOn($user)
            ->causedBy(auth()->user())
            ->log("Profil de l'utilisateur '{$user->name}' mis à jour.");

        return response()->json([
            'message' => 'Profil mis à jour avec succès.',
            'user'    => $user,
        ]);
    }


}
