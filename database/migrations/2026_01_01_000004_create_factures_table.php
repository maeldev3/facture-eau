<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('factures', function (Blueprint $table) {
            $table->id();
            $table->string('numero_facture')->unique(); // ex: FAC-2026-00001
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('releve_id')->nullable()->constrained('releves')->nullOnDelete();
            $table->foreignId('site_id')->constrained('sites')->cascadeOnDelete();
            $table->unsignedTinyInteger('mois');
            $table->unsignedSmallInteger('annee');

            // Index / consommation figés au moment de la facturation
            $table->decimal('ancien_index', 12, 3)->default(0);
            $table->decimal('nouvel_index', 12, 3);
            $table->decimal('consommation', 12, 3);

            $table->decimal('prix_unitaire', 10, 2);
            $table->enum('categorie', ['BP', 'BS']);

            // Montants calculés (voir App\Services\FactureService)
            $table->decimal('consommation_ht', 12, 2);
            $table->decimal('redevance_renouvellement', 12, 2)->default(0);
            $table->decimal('redevance_assainissement', 12, 2)->default(0);
            $table->decimal('redevance_branchement_social', 12, 2)->default(0);
            $table->decimal('taxe_communale', 12, 2)->default(0);
            $table->decimal('compte_commun', 12, 2)->default(0);
            $table->decimal('location_compteur', 12, 2)->default(0);
            $table->decimal('sur_consommation_qte', 12, 3)->default(0);
            $table->decimal('sur_consommation_montant', 12, 2)->default(0);
            $table->decimal('total_ttc', 12, 2);
            $table->decimal('montant_paye', 12, 2)->default(0);

            // Taux appliqués (traçabilité, même si config_taxes change ensuite)
            $table->decimal('taux_renouvellement', 5, 2)->default(2);
            $table->decimal('taux_assainissement', 5, 2)->default(2);
            $table->decimal('taux_branchement_social', 5, 2)->default(2);
            $table->decimal('taux_taxe_communale', 5, 2)->default(6);
            $table->decimal('taux_compte_commun', 5, 2)->default(2);
            $table->decimal('taux_sur_consommation', 5, 2)->default(20);

            $table->date('date_facture')->nullable();
            $table->date('date_echeance')->nullable();

            $table->enum('statut', ['non_payee', 'payee', 'en_retard'])->default('non_payee');
            $table->foreignId('agent_id')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->unique(['client_id', 'mois', 'annee']);
            $table->index(['site_id', 'statut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('factures');
    }
};
