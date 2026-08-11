<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('ref_client')->unique();      // ex: 2019/08/21/MDR/3
            $table->string('code_client')->unique();     // ex: 3/MDR/BP
            $table->string('nom');
            $table->string('prenom')->nullable();
            $table->text('adresse')->nullable();
            $table->string('fokontany')->nullable();
            $table->string('telephone')->nullable();
            $table->string('email')->nullable();
            $table->enum('categorie', ['BP', 'BS'])->default('BP'); // Branchement Particulier / Social
            $table->string('ref_compteur')->nullable();
            $table->foreignId('site_id')->constrained('sites')->cascadeOnDelete();
            $table->boolean('is_solvable')->default(true); // client solvable -> soumis à la taxe communale
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['site_id', 'categorie']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
