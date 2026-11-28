<?php

/**
 * Lo que el equipo edita del contrato de una reserva (el resto lo pone el
 * servidor). Las listas se escriben una línea por elemento; los textos se
 * guardan sin marcas de estilo (** o __), que son solo de la plantilla.
 *
 * Traslado de `contractInputSchema`.
 */

namespace App\Http\Requests\Panel;

use App\Domain\Contracts;

class ContractForm extends PanelFormRequest
{
    /** Campos que llegan como texto de varias líneas y se guardan como lista. */
    private const LISTS = ['eventDetails' => 8, 'services' => 30, 'deliverables' => 30, 'deadlines' => 12];

    /** Convierte las áreas de texto en listas y limpia el DNI ("71 002.837" → "71002837"). */
    protected function prepareForValidation(): void
    {
        $merge = [];
        foreach (array_keys(self::LISTS) as $key) {
            $merge[$key] = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->input($key, '')))));
        }
        $merge['clientDocument'] = strtoupper(preg_replace('/[\s.]/', '', (string) $this->input('clientDocument', '')));
        $this->merge($merge);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $text = fn (int $min, int $max) => [$min > 0 ? 'required' : 'nullable', 'string', "min:{$min}", "max:{$max}"];
        $rules = [
            'contractDate' => ['required', $this->calendarDate()],
            'clientName' => $text(3, 120),
            'clientDocument' => ['nullable', 'regex:/^[\dA-Z-]{6,15}$/'],
            'treatment' => ['required', 'in:la,el'],
            'protagonists' => $text(2, 80),
            'occasion' => $text(2, 80),
            'eventTitle' => $text(3, 120),
            'coverage' => $text(2, 40),
            'startTime' => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'endTime' => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'packageLabel' => $text(3, 80),
            'videoFormat' => $text(5, 1000),
            'photoFormat' => $text(5, 1000),
            'balanceMoment' => $text(5, 300),
            'extraClauses' => $text(0, 3000),
        ];
        foreach (self::LISTS as $key => $max) {
            $rules[$key] = ['array', "max:{$max}"];
            $rules["{$key}.*"] = ['string', 'min:2', 'max:400'];
        }
        $rules['services'][] = 'min:1';

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            '*.required' => 'Completa este campo',
            '*.min' => 'Completa este campo',
            '*.max' => 'Máximo :max caracteres',
            'clientDocument.regex' => 'Escribe el DNI (8 dígitos) o el documento sin letras raras',
            'startTime.regex' => 'Hora como 16:00',
            'endTime.regex' => 'Hora como 16:00',
            'services.min' => 'Escribe al menos un servicio',
            'services.max' => 'Máximo :max líneas',
            'deliverables.max' => 'Máximo :max líneas',
            'eventDetails.max' => 'Máximo :max líneas',
            'deadlines.max' => 'Máximo :max líneas',
            '*.*.min' => 'Cada línea debe tener al menos 2 caracteres',
            '*.*.max' => 'Cada línea puede tener hasta 400 caracteres',
        ];
    }

    /** @return array<string, mixed> Datos para ContractService::save. */
    public function payload(): array
    {
        $v = $this->validated();
        $clean = fn ($value) => Contracts::plainText((string) $value);
        $out = [
            'contractDate' => $v['contractDate'],
            'treatment' => $v['treatment'],
            'startTime' => $v['startTime'] ?? null,
            'endTime' => $v['endTime'] ?? null,
            'meal' => $this->boolean('meal'),
            'referralProgram' => $this->boolean('referralProgram'),
            'clientDocument' => $v['clientDocument'] ?? '',
        ];
        foreach (['clientName', 'protagonists', 'occasion', 'eventTitle', 'coverage', 'packageLabel', 'videoFormat', 'photoFormat', 'balanceMoment', 'extraClauses'] as $key) {
            $out[$key] = $clean($v[$key] ?? '');
        }
        foreach (array_keys(self::LISTS) as $key) {
            $out[$key] = array_map($clean, $v[$key] ?? []);
        }

        return $out;
    }
}
