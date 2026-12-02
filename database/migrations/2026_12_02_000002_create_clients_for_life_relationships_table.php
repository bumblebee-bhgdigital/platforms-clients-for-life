<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('clients_for_life_relationships')) {
            return;
        }

        Schema::create('clients_for_life_relationships', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('clients_for_life_id')->constrained('clients_for_life')->cascadeOnDelete();

            // Unsere Seite: Person bei uns (User)
            $table->foreignId('internal_user_id')->constrained('users')->cascadeOnDelete();

            // Kundenseite: Name (Pflicht) + Rolle; optional Verweis auf einen CRM-Kontakt (lose, ohne FK)
            $table->string('customer_name');
            $table->string('customer_role')->nullable();
            $table->unsignedBigInteger('customer_contact_id')->nullable();

            // Verantwortlicher für genau diese Beziehung (Default im Service: internal_user_id)
            $table->foreignId('responsible_user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('clients_for_life_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients_for_life_relationships');
    }
};
