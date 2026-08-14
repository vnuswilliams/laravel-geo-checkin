<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Crée la table de synthèse journalière (une ligne par employé et par jour).
     */
    public function up(): void
    {
        Schema::create('attendance_days', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('employee_id')->index();
            $table->uuid('work_location_id')->nullable()->index();
            $table->date('date');
            $table->dateTime('check_in_at')->nullable();
            $table->dateTime('check_out_at')->nullable();
            $table->string('check_in_status')->nullable();
            $table->string('check_out_status')->nullable();
            $table->unsignedInteger('worked_minutes')->nullable();
            $table->timestamps();

            $table->unique(['employee_id', 'date']);
        });
    }

    /**
     * Supprime la table de synthèse journalière.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance_days');
    }
};
