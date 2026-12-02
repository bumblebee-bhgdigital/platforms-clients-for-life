<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('clients_for_life_health_checks')) {
            return;
        }

        Schema::create('clients_for_life_health_checks', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('clients_for_life_id')->constrained('clients_for_life')->cascadeOnDelete();
            $table->date('checked_on');

            // Die vier Fragen (BROICH.MANAGEMENTMODELL): Ziel, Beobachtung, Hindernis, Lösung (4a Bereich, 4b Gesamtsystem)
            $table->text('goal')->nullable();
            $table->text('observation')->nullable();
            $table->text('obstacle')->nullable();
            $table->text('local_solution')->nullable();
            $table->text('system_support')->nullable();

            // ok | attention — attention erzeugt eine Maßnahme (Planner-Aufgabe), sofern das Planner-Modul geladen ist
            $table->string('result', 20)->default('ok');
            $table->unsignedBigInteger('measure_task_id')->nullable();

            $table->foreignId('checked_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['clients_for_life_id', 'checked_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients_for_life_health_checks');
    }
};
