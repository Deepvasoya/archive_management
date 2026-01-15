<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /**
     * Handle an authentication attempt.
     */
    public function login(Request $request)
    {
        $settings = Setting::first();
        $lang = $settings ? $settings->language : 'fr';

        if ($lang === 'fr') {
            $messages = [
                'email.required'    => "L'email est obligatoire.",
                'email.email'       => "L'email doit être une adresse valide.",
                'password.required' => "Le mot de passe est obligatoire.",
            ];
            $invalidCredentialsMessage = "Les identifiants fournis sont incorrects.";
        } else {
            $messages = [
                'email.required'    => "Email is required.",
                'email.email'       => "The email must be a valid address.",
                'password.required' => "Password is required.",
            ];
            $invalidCredentialsMessage = "The provided credentials are incorrect.";
        }

        $validated = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ], $messages);

        if (!Auth::attempt($validated)) {
            throw ValidationException::withMessages([
                'email' => [$invalidCredentialsMessage],
            ]);
        }

        $user = $request->user()->load('role');

        activity()
            ->performedOn($user)
            ->causedBy($user)
            ->withProperties(['ip' => $request->ip()])
            ->log("L'utilisateur s'est connecté.");

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user'  => $user,
        ]);
    }

    /**
     * Logout the authenticated user.
     */
    public function logout(Request $request)
    {
        $user = $request->user();

        activity()
            ->performedOn($user)
            ->causedBy($user)
            ->withProperties(['ip' => $request->ip()])
            ->log("L'utilisateur s'est déconnecté.");

        $user->tokens()->delete();

        return response()->json(['message' => 'Logged out successfully.']);
    }
}
