<?php

/**
 * - vouchers.batch: lote de vales generados juntos (para listarlos y
 *   descargarlos e imprimirlos de una vez).
 * - reservation_requests.referral_code: código Cliente AK de quien recomendó
 *   al cliente (programa de beneficios del contrato).
 * Compatible con MySQL 5.7.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->string('batch', 16)->nullable()->index()->after('notes');
        });
        Schema::table('reservation_requests', function (Blueprint $table) {
            $table->string('referral_code', 32)->nullable()->index()->after('voucher_code');
        });
    }

    public function down(): void
    {
        Schema::table('reservation_requests', function (Blueprint $table) {
            $table->dropIndex(['referral_code']);
            $table->dropColumn('referral_code');
        });
        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropIndex(['batch']);
            $table->dropColumn('batch');
        });
    }
};
