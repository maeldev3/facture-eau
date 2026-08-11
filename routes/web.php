<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'app' => 'ACOGEMA API',
        'message' => 'Gestion des factures d\'eau - API opérationnelle. Voir /api pour les endpoints.',
    ]);
});
