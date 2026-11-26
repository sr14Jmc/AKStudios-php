<?php

/**
 * Parte comercial (SPEC cap. 9 a 13):
 * - clients: una persona = una ficha. `phone_key` (últimos 9 dígitos) sugiere
 *   coincidencias pero no es único: nunca se fusiona automáticamente.
 * - quote_requests: cotizaciones de la web y del panel, con copia congelada
 *   (snapshot) del paquete y precio, y alternativas.
 * - reservation_requests: reservas; `quote_id` único (una cotización produce
 *   una sola reserva) y precio acordado congelado en `pricing`.
 * - payment_movements: pagos y reembolsos; no se borran, se anulan con motivo.
 * - request_events: historial (auditoría) de cotizaciones y reservas.
 * - code_counters: secuencias de los códigos públicos (AK-COT-2026-0001…).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('full_name');
            $table->string('phone', 32);
            $table->string('phone_key', 16)->index();
            $table->string('email', 191)->nullable();
            $table->string('document_id', 32)->nullable();
            $table->text('notes')->nullable();
            $table->string('client_code', 32)->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('quote_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 32)->unique();
            $table->string('status', 32)->default('en_revision')->index();
            $table->string('package_id', 64)->nullable();
            $table->foreign('package_id')->references('id')->on('packages')->nullOnDelete();
            $table->string('category_id', 64)->nullable();
            $table->json('snapshot');
            $table->string('event_type');
            $table->date('event_date');
            $table->string('location')->nullable();
            $table->integer('guests')->nullable();
            $table->text('notes')->nullable();
            $table->string('client_name');
            $table->string('client_phone', 32);
            $table->string('client_email', 191)->nullable();
            $table->foreignUuid('client_id')->nullable()->index()->constrained('clients')->nullOnDelete();
            $table->string('source', 8)->default('web');
            $table->json('options');
            $table->string('accepted_option_id', 64)->nullable();
            $table->date('valid_until')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('reservation_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 32)->unique();
            $table->string('status', 32)->default('nueva')->index();
            $table->string('service_id', 64);
            $table->string('service_name')->nullable();
            $table->string('package_id', 64)->nullable();
            $table->foreign('package_id')->references('id')->on('packages')->nullOnDelete();
            $table->string('package_name')->nullable();
            $table->date('event_date')->index();
            $table->string('start_time', 8)->nullable();
            $table->integer('guests')->nullable();
            $table->string('location')->nullable();
            $table->text('notes')->nullable();
            $table->string('client_name');
            $table->string('client_phone', 32);
            $table->string('client_email', 191)->nullable();
            $table->foreignUuid('client_id')->nullable()->index()->constrained('clients')->nullOnDelete();
            $table->foreignUuid('quote_id')->nullable()->unique()->constrained('quote_requests')->nullOnDelete();
            $table->json('pricing')->nullable();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('payment_movements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('reservation_id')->index()->constrained('reservation_requests')->restrictOnDelete();
            $table->string('kind', 16);
            $table->integer('amount_cents');
            $table->date('paid_on')->index();
            $table->string('method', 32);
            $table->string('operation_number', 64)->nullable();
            $table->text('note')->nullable();
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->text('void_reason')->nullable();
            $table->foreignUuid('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('request_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('request_type', 16);
            $table->uuid('request_id');
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->text('note')->nullable();
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['request_type', 'request_id']);
        });

        Schema::create('code_counters', function (Blueprint $table) {
            $table->string('scope', 32)->primary();
            $table->integer('value')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('code_counters');
        Schema::dropIfExists('request_events');
        Schema::dropIfExists('payment_movements');
        Schema::dropIfExists('reservation_requests');
        Schema::dropIfExists('quote_requests');
        Schema::dropIfExists('clients');
    }
};
