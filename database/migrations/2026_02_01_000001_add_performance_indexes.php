<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Index de performance.
 *
 * Objectif : couvrir les filtres les plus fréquents des contrôleurs
 * (site_id + mois + annee, tri par nom, recherche client, etc.)
 * pour éviter les full table scans quand la volumétrie grossit.
 *
 * NB : les clés étrangères (foreignId()->constrained()) créent déjà un
 * index simple sur la colonne seule (client_id, site_id, agent_id...),
 * inutile de les dupliquer ici. On ajoute uniquement les index
 * composites / colonnes de tri qui manquent.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            // ORDER BY nom (liste clients) + recherche par nom/prenom
            $table->index('nom');
            $table->index(['site_id', 'is_active']);
        });

        Schema::table('releves', function (Blueprint $table) {
            // Filtrage très fréquent : ?mois=&annee=  et  ?site_id=&mois=&annee=
            $table->index(['mois', 'annee']);
            $table->index(['site_id', 'mois', 'annee']);
        });

        Schema::table('factures', function (Blueprint $table) {
            // Filtrage recapitulatif / liste factures : mois+annee (+ site)
            $table->index(['mois', 'annee']);
            $table->index(['site_id', 'mois', 'annee']);
            // Génération du numéro de facture par année (whereBetween created_at)
            $table->index('created_at');
        });

        Schema::table('paiements', function (Blueprint $table) {
            $table->index('date_paiement');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index('role');
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropIndex(['nom']);
            $table->dropIndex(['site_id', 'is_active']);
        });

        Schema::table('releves', function (Blueprint $table) {
            $table->dropIndex(['mois', 'annee']);
            $table->dropIndex(['site_id', 'mois', 'annee']);
        });

        Schema::table('factures', function (Blueprint $table) {
            $table->dropIndex(['mois', 'annee']);
            $table->dropIndex(['site_id', 'mois', 'annee']);
            $table->dropIndex(['created_at']);
        });

        Schema::table('paiements', function (Blueprint $table) {
            $table->dropIndex(['date_paiement']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
        });
    }
};
