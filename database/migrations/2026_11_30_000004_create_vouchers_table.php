<?php

/**
 * Vales del estudio (regalos, sorteos, campañas). Al reservar con "Canjear
 * vale" la web comprueba el código contra esta lista: que exista, esté
 * activo, no haya vencido, le queden usos y sea del servicio elegido.
 * Los usos se cuentan con las reservas no canceladas que llevan el código.
 * Compatible con MySQL 5.7.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 40)->unique();
            $table->string('description', 120);
            $table->string('service_id', 64)->nullable();
            $table->date('expires_on')->nullable();
            $table->unsignedInteger('max_uses')->default(1);
            $table->boolean('active')->default(true);
            $table->text('notes')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('reservation_requests', function (Blueprint $table) {
            $table->index('voucher_code');
        });
    }

    public function down(): void
    {
        Schema::table('reservation_requests', function (Blueprint $table) {
            $table->dropIndex(['voucher_code']);
        });
        Schema::dropIfExists('vouchers');
    }
};
