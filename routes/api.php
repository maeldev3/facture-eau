<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\ConfigTaxeController;
use App\Http\Controllers\Api\FactureController;
use App\Http\Controllers\Api\PaiementController;
use App\Http\Controllers\Api\RecapitulatifController;
use App\Http\Controllers\Api\ReleveController;
use App\Http\Controllers\Api\SiteController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - ACOGEMA Gestion des factures d'eau
|--------------------------------------------------------------------------
*/

// --- Auth (public) ---
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('reset-password', [AuthController::class, 'resetPassword']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
    });
});

// --- Routes protégées ---
Route::middleware('auth:sanctum')->group(function () {

    // Utilisateurs : gestion réservée aux admins de site (leur propre site,
    // cf. UserController) et aux SuperAdmins (tous sites). Le contrôle fin du
    // rôle attribuable (ex. un admin ne peut pas créer un autre admin/superadmin)
    // est fait dans UserController, pas ici.
    Route::middleware('role:admin,superadmin')->group(function () {
        Route::apiResource('users', UserController::class)->except(['show']);
    });

    // Sites / lieux d'exploitation : lecture scopée à son propre site (voir
    // OwnSiteRecordScope) pour tout le monde ; création et suppression d'un
    // site réservées au SuperAdmin (action au niveau de toute l'organisation).
    Route::middleware('role:superadmin')->group(function () {
        Route::post('sites', [SiteController::class, 'store']);
        Route::delete('sites/{site}', [SiteController::class, 'destroy']);
    });
    Route::apiResource('sites', SiteController::class)->except(['store', 'destroy']);

    // Clients
    Route::get('clients/export', [ClientController::class, 'export']);
    Route::get('clients/import/template', [ClientController::class, 'importTemplate']);
    Route::post('clients/import', [ClientController::class, 'import']);
    Route::post('clients/bulk-delete', [ClientController::class, 'bulkDelete']);
    Route::apiResource('clients', ClientController::class);

    // Relevés
    Route::get('releves/ancien-index', [ReleveController::class, 'ancienIndexParDefaut']);
    Route::get('releves/export', [ReleveController::class, 'export']);
    Route::get('releves/import/template', [ReleveController::class, 'importTemplate']);
    Route::post('releves/import', [ReleveController::class, 'import']);
    Route::post('releves/bulk-delete', [ReleveController::class, 'bulkDelete']);
    Route::apiResource('releves', ReleveController::class)->except(['store'])->parameters(['releves' => 'releve']);
    Route::post('releves', [ReleveController::class, 'store']);

    // Factures
    Route::get('factures/export', [FactureController::class, 'export']);
    Route::get('factures/import/template', [FactureController::class, 'importTemplate']);
    Route::post('factures/import', [FactureController::class, 'import']);
    Route::post('factures/export-pdf', [FactureController::class, 'exportPdfLot']);
    Route::post('factures/bulk-delete', [FactureController::class, 'bulkDelete']);
    Route::post('factures/generer', [FactureController::class, 'genererDepuisReleve']);
    Route::post('factures/generer-lot', [FactureController::class, 'genererEnLot']);
    Route::get('factures/{facture}/pdf', [FactureController::class, 'pdf']);
    Route::post('factures/{facture}/envoyer-email', [FactureController::class, 'envoyerEmail']);
    Route::apiResource('factures', FactureController::class)->except(['update']);

    // Paiements (imbriqués sous factures)
    Route::get('factures/{facture}/paiements', [PaiementController::class, 'index']);
    Route::post('factures/{facture}/paiements', [PaiementController::class, 'store']);
    Route::delete('paiements/{paiement}', [PaiementController::class, 'destroy']);

    // Récapitulatif des consommations
    Route::prefix('recapitulatif')->group(function () {
        Route::get('/', [RecapitulatifController::class, 'index']);
        Route::get('export', [RecapitulatifController::class, 'export']);
        Route::get('pdf', [RecapitulatifController::class, 'pdf']);
        Route::post('envoyer-email', [RecapitulatifController::class, 'envoyerEmail']);
    });

    // Configuration des taxes : lecture ouverte à tout utilisateur authentifié
    // (nécessaire pour afficher les taux applicables), écriture réservée aux
    // admins de site (leur propre site, cf. ConfigTaxeController) et SuperAdmin
    // (tout site, y compris la config globale).
    Route::get('config-taxes', [ConfigTaxeController::class, 'index']);
    Route::get('config-taxes/actuelle', [ConfigTaxeController::class, 'actuelle']);
    Route::middleware('role:admin,superadmin')->group(function () {
        Route::post('config-taxes', [ConfigTaxeController::class, 'store']);
        Route::put('config-taxes/{configTaxe}', [ConfigTaxeController::class, 'update']);
    });
});
