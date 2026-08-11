<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Ajoute la valeur 'superadmin' à l'énumération du rôle utilisateur.
 *
 * Écrit en SQL brut (au lieu de $table->enum(...)->change()) pour éviter une
 * dépendance à doctrine/dbal (absente de ce projet, voir composer.json) et pour
 * gérer correctement les deux SGBD supportés par l'application (MySQL en local,
 * Postgres/Neon en production, cf. config/database.php).
 *
 * - MySQL/MariaDB : l'énumération est stockée nativement, on la redéfinit avec MODIFY.
 * - PostgreSQL : Laravel émule enum() par une contrainte CHECK nommée
 *   "<table>_<colonne>_check" ; on la supprime puis on la recrée avec la valeur en plus.
 * - SQLite : aucune contrainte native générée par enum(), rien à faire côté schéma
 *   (la validation applicative via Rule::in() suffit, cf. RegisterRequest / UserController).
 */
return new class extends Migration
{
    public function up(): void
    {
        match (DB::getDriverName()) {
            'mysql' => DB::statement(
                "ALTER TABLE users MODIFY role ENUM('admin','agent','lecteur','superadmin') NOT NULL DEFAULT 'agent'"
            ),
            'pgsql' => (function () {
                DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
                DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('admin','agent','lecteur','superadmin'))");
            })(),
            default => null,
        };
    }

    public function down(): void
    {
        // Rétrograder suppose qu'aucun utilisateur superadmin n'existe plus en base
        // (sinon la contrainte/l'enum rejettera ces lignes) : à faire manuellement
        // après avoir réattribué ces comptes à un autre rôle si nécessaire.
        match (DB::getDriverName()) {
            'mysql' => DB::statement(
                "ALTER TABLE users MODIFY role ENUM('admin','agent','lecteur') NOT NULL DEFAULT 'agent'"
            ),
            'pgsql' => (function () {
                DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
                DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('admin','agent','lecteur'))");
            })(),
            default => null,
        };
    }
};
