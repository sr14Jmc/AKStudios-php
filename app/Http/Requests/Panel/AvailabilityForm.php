<?php

/**
 * Reglas de disponibilidad que el estudio edita en el panel: jornada,
 * separación entre actividades, cupos, anticipación, meses abiertos y días
 * de trabajo.
 *
 * Traslado de `availabilityRulesSchema`.
 */

namespace App\Http\Requests\Panel;

class AvailabilityForm extends PanelFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $time = ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'];

        return [
            'dayStart' => $time,
            'dayEnd' => [...$time, 'after:dayStart'],
            'prepMinutes' => ['required', 'integer', 'min:0', 'max:480'],
            'wrapUpMinutes' => ['required', 'integer', 'min:0', 'max:480'],
            'holdHours' => ['required', 'integer', 'min:1', 'max:720'],
            'maxPerDay' => ['required', 'integer', 'min:1', 'max:50'],
            'minNoticeDays' => ['required', 'integer', 'min:0', 'max:365'],
            'recommendedNoticeDays' => ['required', 'integer', 'min:0', 'max:365'],
            'monthsAhead' => ['required', 'integer', 'min:1', 'max:24'],
            'workingDays' => ['required', 'array', 'min:1'],
            'workingDays.*' => ['integer', 'min:0', 'max:6'],
            'fewSpotsThreshold' => ['required', 'integer', 'min:0', 'max:50'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'dayStart.*' => 'Usa el formato HH:MM',
            'dayEnd.after' => 'El fin debe ser posterior al inicio',
            'dayEnd.*' => 'Usa el formato HH:MM',
            '*.integer' => 'Escribe un número entero',
            '*.min' => 'Revisa este valor (mínimo :min)',
            '*.max' => 'Revisa este valor (máximo :max)',
            'workingDays.*' => 'Elige al menos un día de trabajo',
            '*.required' => 'Completa este dato',
        ];
    }

    /** @return array<string, mixed> Reglas listas para guardar (números enteros). */
    public function payload(): array
    {
        $v = $this->validated();
        $ints = ['prepMinutes', 'wrapUpMinutes', 'holdHours', 'maxPerDay', 'minNoticeDays', 'recommendedNoticeDays', 'monthsAhead', 'fewSpotsThreshold'];
        foreach ($ints as $key) {
            $v[$key] = (int) $v[$key];
        }
        $v['workingDays'] = array_map('intval', $v['workingDays']);

        return $v;
    }
}
