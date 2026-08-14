<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Crée la table des employés utilisée uniquement par les tests.
     */
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('company_id')->index();
            $table->uuid('work_location_id')->nullable()->index();
            $table->string('name');
            $table->timestamps();
        });
    }

    /**
     * Supprime la table des employés de test.
     */
    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
