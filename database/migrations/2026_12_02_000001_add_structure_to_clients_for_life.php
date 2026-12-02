<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('clients_for_life_templates') && ! Schema::hasColumn('clients_for_life_templates', 'structure')) {
            Schema::table('clients_for_life_templates', function (Blueprint $table) {
                // Struktur der Vorlage: {"sections":[{"key","label","type","fields":[…]}]}
                $table->json('structure')->nullable()->after('description');
            });
        }

        if (Schema::hasTable('clients_for_life') && ! Schema::hasColumn('clients_for_life', 'structure')) {
            Schema::table('clients_for_life', function (Blueprint $table) {
                // Momentaufnahme der Vorlagen-Struktur beim Erzeugen (keine Laufzeit-Kopplung an die Vorlage)
                $table->json('structure')->nullable()->after('description');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('clients_for_life_templates', 'structure')) {
            Schema::table('clients_for_life_templates', fn (Blueprint $t) => $t->dropColumn('structure'));
        }
        if (Schema::hasColumn('clients_for_life', 'structure')) {
            Schema::table('clients_for_life', fn (Blueprint $t) => $t->dropColumn('structure'));
        }
    }
};
