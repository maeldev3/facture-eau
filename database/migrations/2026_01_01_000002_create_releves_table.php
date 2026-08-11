<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('releves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('site_id')->constrained('sites')->cascadeOnDelete();
            $table->unsignedTinyInteger('mois');   // 1-12
            $table->unsignedSmallInteger('annee'); // ex: 2026
            $table->decimal('ancien_index', 12, 3)->default(0);
            $table->decimal('nouvel_index', 12, 3);
            $table->decimal('consommation', 12, 3)->storedAs('nouvel_index - ancien_index');
            $table->date('date_releve')->nullable();
            $table->foreignId('agent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('remarque')->nullable();
            $table->timestamps();

            $table->unique(['client_id', 'mois', 'annee']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('releves');
    }
};
