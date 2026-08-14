<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Crée la table des sites de travail de référence (définis côté admin).
     */
    public function up(): void
    {
        Schema::create('work_locations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('company_id')->index();
            $table->string('name');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->unsignedInteger('radius_meters');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Supprime la table des sites de travail.
     */
    public function down(): void
    {
        Schema::dropIfExists('work_locations');
    }
};
