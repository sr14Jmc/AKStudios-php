<?php

/**
 * quote_requests.referral_code: código Cliente AK de quien recomendó al
 * cliente que pidió la cotización (programa de beneficios del contrato).
 * Al convertir la cotización en reserva, el código pasa a la reserva.
 * Compatible con MySQL 5.7.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quote_requests', function (Blueprint $table) {
            $table->string('referral_code', 32)->nullable()->index()->after('client_id');
        });
    }

    public function down(): void
    {
        Schema::table('quote_requests', function (Blueprint $table) {
            $table->dropIndex(['referral_code']);
            $table->dropColumn('referral_code');
        });
    }
};
