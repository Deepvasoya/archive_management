<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VersionController;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ExerciseController;
use App\Http\Controllers\FolderController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\SettingController;
use Illuminate\Support\Facades\Storage;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('exercises', [ExerciseController::class, 'index'])
        ->middleware('permission:voir_exercices');
    Route::post('exercises', [ExerciseController::class, 'store'])
        ->middleware('permission:creer_exercices');
    Route::put('exercises/{exercise}', [ExerciseController::class, 'update'])
        ->middleware('permission:modifier_exercices');
    Route::delete('exercises/{exercise}', [ExerciseController::class, 'destroy'])
        ->middleware('permission:supprimer_exercices');

    Route::get('folders', [FolderController::class, 'index'])
        ->middleware('permission:voir_dossiers');
    Route::post('folders', [FolderController::class, 'store'])
        ->middleware('permission:creer_dossiers');
    Route::put('folders/{folder}', [FolderController::class, 'update'])
        ->middleware('permission:modifier_dossiers');
    Route::delete('folders/{folder}', [FolderController::class, 'destroy'])
        ->middleware('permission:supprimer_dossiers');

    Route::get('documents', [DocumentController::class, 'index'])
        ->middleware('permission:voir_documents');
    Route::post('documents', [DocumentController::class, 'store'])
        ->middleware('permission:creer_documents');
    Route::put('documents/{document}', [DocumentController::class, 'update'])
        ->middleware('permission:modifier_documents');
    Route::delete('documents/{document}', [DocumentController::class, 'destroy'])
        ->middleware('permission:supprimer_documents');
    Route::get('documents/latest/{document}', [DocumentController::class, 'viewLatestVersion'])
        ->middleware('permission:voir_documents');

    Route::get('categories', [CategoryController::class, 'index'])
        ->middleware('permission:voir_categories');
    Route::post('categories', [CategoryController::class, 'store'])
        ->middleware('permission:creer_categories');
    Route::put('categories/{category}', [CategoryController::class, 'update'])
        ->middleware('permission:modifier_categories');
    Route::delete('categories/{category}', [CategoryController::class, 'destroy'])
        ->middleware('permission:supprimer_categories');

    Route::get('users', [UserController::class, 'index'])
        ->middleware('permission:voir_utilisateurs');
    Route::post('users', [UserController::class, 'store'])
        ->middleware('permission:creer_utilisateurs');
    Route::put('users/{user}', [UserController::class, 'update'])
        ->middleware('permission:modifier_utilisateurs');
    Route::delete('users/{user}', [UserController::class, 'destroy'])
        ->middleware('permission:supprimer_utilisateurs');
    Route::post('users/{user}/reset-password', [UserController::class, 'resetPassword'])
        ->middleware('permission:reinitialiser_mots_passe_utilisateurs');
    Route::put('profile', [UserController::class, 'updateProfile']);

    Route::get('roles', [RoleController::class, 'index'])
        ->middleware('permission:voir_roles');
    Route::post('roles', [RoleController::class, 'store'])
        ->middleware('permission:creer_roles');
    Route::put('roles/{role}', [RoleController::class, 'update'])
        ->middleware('permission:modifier_roles');
    Route::delete('roles/{role}', [RoleController::class, 'destroy'])
        ->middleware('permission:supprimer_roles');

    Route::get('versions', [VersionController::class, 'index'])
        ->middleware('permission:voir_versions');
    Route::post('versions/{document}', [VersionController::class, 'store'])
        ->middleware('permission:creer_versions');
    Route::get('versions/{version}/download', [VersionController::class, 'downloadFile'])
        ->middleware('permission:voir_versions');

    Route::get('document-report', [ReportController::class, 'index'])
        ->middleware('permission:voir_rapports_documents');
    Route::get('pdf-document-report/generate', [ReportController::class, 'generatePdfDocumentReport'])
        ->middleware('permission:generer_rapports_documents');
    Route::get('logs', [LogController::class, 'index'])
        ->middleware('permission:voir_activite_utilisateurs');
    Route::get('excel-document-report/generate', [ReportController::class, 'generateDocumentReportExcel'])
        ->middleware('permission:generer_rapports_documents');

    Route::get('settings', [SettingController::class, 'index'])
        ->middleware('permission:modifier_parametres');
    Route::post('settings', [SettingController::class, 'update'])
        ->middleware('permission:modifier_parametres');
    Route::get('logo', function () {
        $filename = 'images/logo.png';
        if (! Storage::disk('public')->exists($filename)) {
            abort(404, 'Logo not found');
        }
        $file = Storage::disk('public')->get($filename);
        $mimeType = Storage::disk('public')->mimeType($filename);
        return response($file, 200)->header('Content-Type', $mimeType);
    });

    Route::get('dashboard/stats', [DashboardController::class, 'stats'])
        ->middleware('permission:voir_tableau_bord');
    Route::get('dashboard/documents-trend', [DashboardController::class, 'documentsTrend'])
        ->middleware('permission:voir_tableau_bord');
    Route::get('dashboard/recent-documents', [DashboardController::class, 'recentDocuments'])
        ->middleware('permission:voir_tableau_bord');
    Route::get('dashboard/top-categories', [DashboardController::class, 'topCategories'])
        ->middleware('permission:voir_tableau_bord');
    Route::get('dashboard/activity-logs', [DashboardController::class, 'criticalActions'])
        ->middleware('permission:voir_tableau_bord');
});

