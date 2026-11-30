<?php

/**
 * Base de los formularios del panel: solo para la sesión del equipo (la
 * ruta ya lo exige) y con ayudas para montos escritos en soles.
 *
 * Los montos llegan como texto ("1,800", "435.50", "S/ 90") y se guardan en
 * céntimos enteros con Domain\Money::parseInput.
 */

namespace App\Http\Requests\Panel;

use App\Domain\CalendarDate;
use App\Domain\Money;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

abstract class PanelFormRequest extends FormRequest
{
    /** Tope de un importe: S/ 1 000 000. */
    private const MAX_CENTS = 100_000_000;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** Regla: texto que se puede leer como soles (vacío permitido si el campo es opcional). */
    protected function soles(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            $cents = is_scalar($value) ? Money::parseInput((string) $value) : null;
            if ($cents === null) {
                $fail('Escribe un monto válido, p. ej. 1800 o 435.50');
            } elseif ($cents > self::MAX_CENTS) {
                $fail('El monto es demasiado alto');
            }
        };
    }

    /** Regla: fecha "YYYY-MM-DD" real. */
    protected function calendarDate(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            if (! is_string($value) || ! CalendarDate::isValid($value)) {
                $fail('Elige una fecha válida');
            }
        };
    }

    /** Regla: foto de la biblioteca ("/uploads/…", "/images/…") o URL https://. Vacío = sin foto. */
    protected function image(): array
    {
        return ['nullable', 'string', 'max:500', function (string $attribute, mixed $value, Closure $fail) {
            if (is_string($value) && $value !== '' && ! str_starts_with($value, '/') && ! preg_match('#^https?://#', $value)) {
                $fail('Usa una foto de la biblioteca o una URL https://');
            }
        }];
    }

    /** Texto de varias líneas → lista sin líneas vacías. */
    protected function lines(?string $value): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $value))));
    }

    /** Céntimos de un campo en soles (0 si está vacío). */
    protected function cents(?string $value): int
    {
        return $value === null || trim($value) === '' ? 0 : (int) Money::parseInput($value);
    }

    /** Texto recortado o null si está vacío. */
    protected function text(?string $value): ?string
    {
        $value = $value === null ? '' : trim($value);

        return $value === '' ? null : $value;
    }
}
