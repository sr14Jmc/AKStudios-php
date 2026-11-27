<?php

/**
 * Piezas comunes de cotizaciones y reservas:
 * - nextSequence: siguiente número de un código público (AK-COT-2026-0001,
 *   AK-261126-001…), sin repetir aunque lleguen dos solicitudes a la vez;
 * - lockDay: candado por fecha para no superar el cupo de un día;
 * - recordEvent: historial (auditoría) de cada cambio de estado.
 *
 * nextSequence y lockDay deben llamarse DENTRO de una transacción: el
 * candado (SELECT … FOR UPDATE) dura hasta que la transacción termina.
 * En MySQL bloquea solo esa fila; en SQLite (pruebas) toda la base.
 *
 * Traslado de `requests.shared.ts` y del candado `pg_advisory_xact_lock`
 * de la versión React (MySQL 5.7 no tiene candados por transacción, así que
 * se usa una fila de `code_counters` como candado).
 */

namespace App\Services;

use App\Models\RequestEvent;
use Illuminate\Support\Facades\DB;

class RequestService
{
    /** Siguiente valor de la secuencia `$scope` (empieza en 1). */
    public function nextSequence(string $scope): int
    {
        $this->lockRow($scope);
        $value = (int) DB::table('code_counters')->where('scope', $scope)->value('value') + 1;
        DB::table('code_counters')->where('scope', $scope)->update(['value' => $value]);

        return $value;
    }

    /**
     * Candado de una fecha: si dos personas piden el último cupo del mismo
     * día a la vez, la segunda espera, vuelve a contar y recibe "sin cupos".
     */
    public function lockDay(string $date): void
    {
        $this->lockRow('DAY-'.$date);
    }

    /** Registra un cambio de estado en el historial. */
    public function recordEvent(string $requestType, string $requestId, ?string $fromStatus, string $toStatus, ?string $note = null, ?string $userId = null): void
    {
        RequestEvent::query()->create([
            'request_type' => $requestType,
            'request_id' => $requestId,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'note' => $note,
            'user_id' => $userId,
        ]);
    }

    /**
     * Historial de una solicitud, del más antiguo al más reciente, con el
     * nombre de quien hizo cada cambio (null = la web).
     *
     * @return \Illuminate\Support\Collection<int, RequestEvent>
     */
    public function events(string $requestType, string $requestId): \Illuminate\Support\Collection
    {
        return RequestEvent::query()->with('user:id,name')
            ->where('request_type', $requestType)->where('request_id', $requestId)
            ->orderBy('created_at')->get();
    }

    /** Crea la fila si falta y la bloquea hasta el final de la transacción. */
    private function lockRow(string $scope): void
    {
        DB::table('code_counters')->insertOrIgnore(['scope' => $scope, 'value' => 0]);
        DB::table('code_counters')->where('scope', $scope)->lockForUpdate()->first();
    }
}
