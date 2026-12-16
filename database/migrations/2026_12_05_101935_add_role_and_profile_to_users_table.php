<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role')->default('client'); // 'admin', 'provider', 'client'
                $table->unsignedBigInteger('provider_id')->nullable();
                $table->unsignedBigInteger('client_id')->nullable();

                $table->foreign('provider_id')->references('id')->on('providers')->nullOnDelete();
                $table->foreign('client_id')->references('id')->on('clients')->nullOnDelete();
            });
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            Schema::table('users', function (Blueprint $table) {
                // Es importante eliminar primero las llaves foráneas antes de borrar las columnas
                $table->dropForeign(['provider_id']);
                $table->dropForeign(['client_id']);

                // Luego eliminamos las columnas en orden inverso o agrupadas
                $table->dropColumn(['role', 'provider_id', 'client_id']);
            });
        });
    }
};