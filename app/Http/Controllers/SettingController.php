<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;


class SettingController extends Controller
{
    /**
     * Return the current settings.
     */
    public function index()
    {
        $settings = Setting::first();
        if (!$settings) {
            $settings = Setting::create([
                'company_name' => 'STRATUSWEB',
                'manager'      => 'Youssef',
                'logo'         => 'logo.png',
                'address'      => 'N°189 Lot Ikhtiar Hay Firdaous, Marrakesh 40080',
                'phone_number' => '+212 123 456 789',
                'email'        => 'contact@entreprise.com',
                'website'      => 'https://www.stratusweb.info/',
                'language'     => 'fr'
            ]);
        }
        return response()->json($settings);
    }

    /**
     * Update the settings.
     */
    public function update(Request $request)
    {
        $rules = [
            'logo'         => 'sometimes|file|mimes:jpeg,jpg,png,svg|max:2048',
            'company_name' => 'required|string',
            'manager'      => 'required|string',
            'address'      => 'required|string',
            'phone_number' => 'required|string',
            'email'        => 'required|email',
            'website'      => 'required|url',
            'language'     => 'required|in:fr,en'
        ];

        $settings = Setting::first();
        $lang = $settings ? $settings->language : 'fr';

        if ($lang=='fr'){
            $messages = [
                'company_name.required' => "Le nom de l'entreprise est obligatoire.",
                'manager.required'      => "Le nom du manager est obligatoire.",
                'address.required'      => "L'adresse de l'entreprise est obligatoire.",
                'phone_number.required' => "Le numéro de téléphone est obligatoire.",
                'email.required'        => "L'adresse email est obligatoire.",
                'email.email'           => "L'adresse email doit être valide.",
                'website.required'      => "Le site web est obligatoire.",
                'website.url'           => "Le site web doit être une URL valide.",
                'language.required'     => "La langue est obligatoire.",
                'language.in'           => "La langue doit être 'fr' ou 'en'."
            ];
        }else{
            $messages = [
                'company_name.required' => "Company name is required.",
                'manager.required'      => "Manager name is required.",
                'address.required'      => "Company address is required.",
                'phone_number.required' => "Phone number is required.",
                'email.required'        => "Email address is required.",
                'email.email'           => "Email address must be valid.",
                'website.required'      => "Website is required.",
                'website.url'           => "Website must be a valid URL.",
                'language.required'     => "Language is required.",
                'language.in'           => "Language must be 'fr' or 'en'."
            ];
        }



        $validated = $request->validate($rules, $messages);

        $settings = Setting::first();
        if (!$settings) {
            $settings = Setting::create([]);
        }

        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $filename = 'logo.png';
            $storagePath = 'images/' . $filename;

            // Check and delete the old logo.
            if (Storage::disk('public')->exists($storagePath)) {
                Log::debug('Deleting old logo', ['logo' => $storagePath]);
                Storage::disk('public')->delete($storagePath);
            } else {
                Log::debug('Old logo not found', ['logo' => $storagePath]);
            }

            $storedPath = $file->storeAs('images', $filename, 'public');
            Log::debug('Stored new logo', ['path' => $storedPath]);

            $validated['logo'] = $filename;
        }

        $settings->update($validated);

        activity()
            ->performedOn($settings)
            ->causedBy(Auth::user())
            ->log("Les paramètres de l'entreprise ont été mis à jour.");

        return response()->json([
            'message'  => 'Paramètres mis à jour avec succès.',
            'settings' => $settings
        ]);
    }
}
