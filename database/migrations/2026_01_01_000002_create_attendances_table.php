<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Crée la table des logs bruts de chaque événement de pointage.
     */
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('employee_id')->index();
            $table->uuid('work_location_id')->nullable()->index();
            $table->string('type');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->unsignedInteger('distance_meters')->nullable();
            $table->unsignedInteger('accuracy_meters')->nullable();
            $table->string('status');
            $table->string('ip_address', 45)->nullable();
            $table->dateTime('recorded_at');
            $table->timestamps();

            $table->index(['employee_id', 'recorded_at']);
        });
    }

    /**
     * Supprime la table des logs de pointage.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
