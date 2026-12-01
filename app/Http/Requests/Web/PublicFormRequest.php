<?php

/**
 * Base de los formularios públicos (cotizar, reservar, consultar reserva).
 *
 * - Si algo no pasa la validación, responde JSON con un mensaje corto por
 *   campo, igual que la versión React:
 *   { "status": "invalid", "message": "Revisa los datos marcados.", "fields": {…} }
 * - Reglas y mensajes comunes de contacto, invitados, lugar, notas,
 *   antispam (campo trampa "website") e idempotencia.
 *
 * Traslado de los esquemas de `packages/validation`.
 */

namespace App\Http\Requests\Web;

use App\Domain\CalendarDate;
use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

abstract class PublicFormRequest extends FormRequest
{
    /** WhatsApp: dígitos, espacios o guiones, con "+" opcional (7 a 20). */
    public const PHONE_PATTERN = '/^\+?[0-9\s-]{7,20}$/';

    /** Código Cliente AK de quien recomendó: AK-2026-001 (opcional). */
    public const REFERRAL_PATTERN = '/^\s*[Aa][Kk]-\d{4}-\d{3,}\s*$/';

    /** Formularios abiertos a cualquier visitante. */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Reglas comunes de contacto y detalles del evento.
     *
     * @return array<string, mixed>
     */
    protected function contactRules(): array
    {
        return [
            'fullName' => ['required', 'string', 'min:3', 'max:120'],
            'phone' => ['required', 'string', 'regex:'.self::PHONE_PATTERN],
            'email' => ['nullable', 'string', 'email', 'max:191'],
            'guests' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'location' => ['nullable', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:1000'],
            // Campo trampa: oculto para personas; si viene lleno, es un robot.
            'website' => ['nullable', 'max:0'],
            'idempotencyKey' => ['nullable', 'uuid'],
            // Código Cliente AK de quien lo recomendó (programa de beneficios).
            'referralCode' => ['nullable', 'string', 'regex:'.self::REFERRAL_PATTERN],
        ];
    }

    /** Regla de fecha "YYYY-MM-DD" real (sin conversiones de zona horaria). */
    protected function calendarDate(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            if (! is_string($value) || ! CalendarDate::isValid($value)) {
                $fail('Elige una fecha válida');
            }
        };
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'fullName.required' => 'Escribe tu nombre completo',
            'fullName.min' => 'Escribe tu nombre completo',
            'fullName.max' => 'Máximo 120 caracteres',
            'phone.required' => 'Escribe un número de WhatsApp válido',
            'phone.regex' => 'Escribe un número de WhatsApp válido',
            'email.email' => 'Correo no válido',
            'email.max' => 'Correo no válido',
            'guests.integer' => 'Escribe un número entero',
            'guests.min' => 'Escribe un número mayor a 0',
            'guests.max' => 'Máximo 5000 invitados',
            'location.max' => 'Máximo 160 caracteres',
            'notes.max' => 'Máximo 1000 caracteres',
            'website.max' => 'Revisa los datos',
            'idempotencyKey.uuid' => 'Recarga la página e inténtalo de nuevo',
            'referralCode.*' => 'El código Cliente AK tiene la forma AK-2026-001',
            'eventDate.required' => 'Elige una fecha válida',
            'string' => 'Revisa este dato',
        ];
    }

    /** Responde con el primer mensaje de cada campo (sin redirigir). */
    protected function failedValidation(Validator $validator): void
    {
        $fields = [];
        foreach ($validator->errors()->messages() as $key => $messages) {
            // "extras.0.quantity" → "extras" (el formulario lo muestra junto).
            $fields[explode('.', $key)[0]] ??= $messages[0];
        }

        throw new HttpResponseException(response()->json([
            'status' => 'invalid',
            'code' => 'VALIDATION_ERROR',
            'message' => 'Revisa los datos marcados.',
            'fields' => $fields,
        ], 422));
    }
}
