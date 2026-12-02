<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('clients_for_life_touchpoints')) {
            return;
        }

        Schema::create('clients_for_life_touchpoints', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('clients_for_life_id')->constrained('clients_for_life')->cascadeOnDelete();

            // Art: annual_meeting | early_warning_visit | call | visit | other
            $table->string('type', 40)->default('other');
            $table->string('title');
            $table->date('scheduled_on');
            $table->timestamp('done_at')->nullable();

            // Wiederkehrend: Abstand in Monaten (Jahresmeeting = 12). Beim Erledigen entsteht der nächste Termin.
            $table->unsignedSmallInteger('recurrence_months')->nullable();

            $table->foreignId('responsible_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['clients_for_life_id', 'scheduled_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients_for_life_touchpoints');
    }
};
