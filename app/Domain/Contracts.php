<?php

/**
 * Contrato de prestación de servicios (SPEC cap. 14): plantilla FIJA del
 * estudio, tomada del contrato que el dueño usa hoy (boda, 27/11/2026). La
 * estructura y la redacción no cambian; solo se llenan los datos de cada
 * reserva (fechas, cliente, DNI, lugares, horario, servicios, entregables,
 * montos, código de cliente).
 *
 * `clauses()` devuelve las cláusulas numeradas (PRIMERO, SEGUNDO…); si se
 * quita una opcional (la comida, el programa Cliente AK) la numeración se
 * corre sola. Marcas de estilo que el PDF convierte: **negrita**, __cursiva__
 * y ***negrita cursiva***.
 *
 * Los datos del contrato (`$data`) son un arreglo con la misma forma que
 * `ContractData` de la versión React: contractDate, place, studio{…},
 * client{name, document, treatment, code}, protagonists, occasion, event{…},
 * packageLabel, services[], deliverables[], delivery{…}, payment{…}, options{…}.
 *
 * Traslado de `codigo/packages/core/src/contracts.ts`.
 */

namespace App\Domain;

final class Contracts
{
    public const STATUS_LABELS = [
        'borrador' => 'Borrador',
        'enviado' => 'Enviado al cliente',
        'aceptado' => 'Aceptado',
        'anulado' => 'Anulado',
    ];

    /** Textos por defecto del estudio (se cambian en Ajustes → Contrato). */
    public const DEFAULT_TEXTS = [
        'videoFormat' => 'Online mediante TransferNow (descarga tipo WeTransfer). También se agrega al USB. Los videos se envían a través de un enlace privado para revisión y aprobación.',
        'photoFormat' => 'Archivos en jpg, mediante Pic Time en máxima resolución a través de galería privada, la cual podrán compartir con familiares y estará disponible por un plazo de 15 días. También se agrega al USB.',
        'deadlines' => [
            'Fotografía (30 días hábiles máximo luego del día del evento).',
            'Videos (30 días hábiles como máximo luego de realizado el evento).',
            'Fotografías impresas (30 días hábiles máximo luego del día del evento).',
        ],
        'balanceMoment' => 'cuando el equipo de AK JhamilMc Studios haya concluido de cubrir el evento',
    ];

    private const ORDINALS = ['PRIMERO', 'SEGUNDO', 'TERCERO', 'CUARTO', 'QUINTO', 'SEXTO', 'SÉPTIMO', 'OCTAVO', 'NOVENO', 'DÉCIMO', 'UNDÉCIMO', 'DUODÉCIMO', 'DECIMOTERCERO', 'DECIMOCUARTO'];

    private const MONTHS = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

    /** "2026-10-30" → "30 de octubre del 2026" (como en el contrato del estudio). */
    public static function longDate(string $date): string
    {
        [$y, $m, $d] = array_map('intval', explode('-', $date));

        return "{$d} de ".self::MONTHS[$m - 1]." del {$y}";
    }

    /** "2026-11-27" → "27 / 11 / 2026". */
    public static function shortDate(string $date): string
    {
        [$y, $m, $d] = explode('-', $date);

        return "{$d} / {$m} / {$y}";
    }

    /** Quita las marcas de estilo de un texto escrito por personas. */
    public static function plainText(string $value): string
    {
        return trim(preg_replace('/\*+|_{2,}/', '', $value));
    }

    /**
     * "la cliente" o "el cliente" con sus contracciones.
     *
     * @return array{the: string, The: string, toThe: string, ofThe: string, upper: string}
     */
    public static function party(string $treatment): array
    {
        return $treatment === 'la'
            ? ['the' => 'la cliente', 'The' => 'La cliente', 'toThe' => 'a la cliente', 'ofThe' => 'de la cliente', 'upper' => 'DE LA CLIENTE']
            : ['the' => 'el cliente', 'The' => 'El cliente', 'toThe' => 'al cliente', 'ofThe' => 'del cliente', 'upper' => 'DEL CLIENTE'];
    }

    /**
     * Cláusulas del contrato, numeradas y con los datos puestos. Cada una:
     * ordinal, title (opcional), separator (" – " o ": ") y blocks (párrafos,
     * subtítulos y listas).
     *
     * @return list<array<string, mixed>>
     */
    public static function clauses(array $data): array
    {
        $studio = $data['studio']['name'];
        $rep = $data['studio']['representative'] ?: '________________';
        $client = "**{$data['client']['name']}**";
        $who = self::party($data['client']['treatment']);
        $p = $data['payment'];
        $soles = fn (int $cents) => Money::of($cents)->format();
        $bullets = fn (array $items) => ['type' => 'list', 'style' => 'bullet', 'items' => array_map(fn ($text) => ['text' => $text], $items)];
        $paragraph = fn (string $text) => ['type' => 'p', 'text' => $text];
        $subheading = fn (string $text) => ['type' => 'subheading', 'text' => $text];
        $clauses = [];

        $clauses[] = ['blocks' => array_merge(
            [
                $paragraph("{$studio} prestará servicios en la fecha y lugares establecidos con anterioridad a {$client}, con motivo de la celebración de {$data['occasion']}, cumpliendo los siguientes servicios:"),
                $subheading("Servicios Contratados ({$data['packageLabel']}):"),
                $bullets($data['services']),
            ],
            $data['deliverables'] ? [$subheading('Se entregará:'), $bullets($data['deliverables'])] : [],
        )];

        $clauses[] = ['blocks' => [
            $paragraph('Los formatos, plazos y formas de entrega de los servicios contratados son los siguientes:'),
            $subheading('Formato de entrega video:'),
            $paragraph($data['delivery']['videoFormat']),
            $subheading('Formato de entrega fotografía:'),
            $paragraph($data['delivery']['photoFormat']),
            $subheading('Plazos de entrega:'),
            $paragraph('Una vez que se realizó el evento se cumplen los siguientes plazos:'),
            $bullets($data['delivery']['deadlines']),
        ]];

        $clauses[] = ['blocks' => [
            $paragraph("Sobre la privacidad, difusión en redes sociales y derechos del material audiovisual se establece que son propiedad de {$client}. El material audiovisual (fotografía y video) comprado no podrá ser revendido y solo puede ser usado de forma personal por {$data['protagonists']}."),
            $paragraph("{$studio} se reserva el derecho a usar el material en sus redes sociales sin el permiso de {$data['protagonists']}. A excepción del video resumen, pues se utiliza como publicidad."),
        ]];

        if ($data['options']['meal']) {
            $clauses[] = ['blocks' => [$paragraph("{$rep} y su equipo contarán con una comida durante el evento, al tratarse de una cobertura de {$data['event']['coverage']}.")]];
        }

        $clauses[] = ['blocks' => [
            $paragraph("{$studio} **no se responsabiliza** de la ausencia de fotografías de personas concretas, aunque se tratará por todos los medios de retratar a los invitados principales que interactúan más con {$data['protagonists']} a lo largo del evento: padres, padrinos, amigos, hermanos, abuelos, entre otros."),
        ]];

        $paymentText = match (true) {
            $p['depositPercent'] >= 100 => "El pago total ({$soles($p['totalCents'])}) se realiza al momento de formalizar este acuerdo.",
            $p['depositPercent'] <= 0 => "El pago total ({$soles($p['totalCents'])}) se realiza {$p['balanceMoment']}.",
            default => "Un adelanto del {$p['depositPercent']}% del total presupuestado ({$soles($p['depositCents'])}) al momento de formalizar este acuerdo y el ".(100 - $p['depositPercent'])."% restante ({$soles($p['balanceCents'])}) {$p['balanceMoment']}.",
        };
        $clauses[] = ['blocks' => [
            $paragraph("Por las actividades antes descritas, {$client} pagará a {$studio} la suma de **{$soles($p['totalCents'])}**, precio fijo por la totalidad de los servicios del ".mb_strtolower($data['packageLabel']).'; sin incluir los precios del traslado.'),
            $subheading('El pago se realiza con la siguiente modalidad:'),
            $paragraph($paymentText),
        ]];

        $clauses[] = [
            'title' => "CLÁUSULAS DE INCUMPLIMIENTO POR PARTE {$who['upper']}:",
            'separator' => ' – ',
            'blocks' => [['type' => 'list', 'style' => 'bullet', 'items' => [
                ['text' => "El no cumplimiento, suspensión o reprogramación del evento por parte de {$client}, por cualquier causa que **SÍ implique** fuerza mayor (fallecimientos, prohibición de eventos por parte del Estado, catástrofe, enfermedad grave, u otra de similar naturaleza), la fecha se podrá reagendar, teniendo en cuenta la disponibilidad de ambas partes, pero sin la devolución del dinero (se debe pactar una fecha para que {$rep} y su equipo puedan asistir). __El dinero ya depositado se actualizará para la nueva fecha.__"],
                ['text' => "En el caso que la nueva fecha supere una diferencia de 6 meses con la fecha original, se actualizarán los precios a los que {$studio} tenga en ese momento (aproximadamente S/100 extra por servicio de fotografía y S/100 por servicio de video)."],
                ['text' => "Por situaciones en las que NO haya fuerza mayor (estas serán consideradas por {$studio}), **no tendrá devolución del dinero depositado**. Por consiguiente, en el caso que se reprograme la fecha, deberá abonar la totalidad nuevamente. El dinero depositado no se podrá traspasar para la nueva fecha ya que, al colocar en el calendario su evento, el equipo audiovisual reserva la fecha rechazando otros posibles eventos/bodas/sesiones y se le hace imposible la contratación con otros clientes, causando daños y perjuicios. Por dicha razón **no se harán reembolsos.**"],
            ]]],
        ];

        $clauses[] = [
            'title' => 'CLÁUSULAS DE INCUMPLIMIENTO POR PARTE DE '.mb_strtoupper($studio).':',
            'separator' => ' – ',
            'blocks' => [['type' => 'list', 'style' => 'bullet', 'items' => [
                ['text' => "Queda en conocimiento de {$client} que {$rep} y su equipo {$studio} respaldarán todo el material. En caso de que no se llegase a cumplir con la realización o entrega de sus servicios, el estudio ***tiene la obligación de hacer la devolución monetaria en su totalidad.***"],
                [
                    'text' => 'En caso de pérdida total del material audiovisual por causas atribuibles al proveedor (fallas técnicas, negligencia, extravío, daño de archivos), este se obliga a:',
                    'sub' => ['style' => 'letter', 'items' => [
                        "Reembolsar el 100% del importe abonado por {$who['the']}.",
                        'Abonar una compensación adicional equivalente al 25% del valor del contrato como indemnización por daños emocionales.',
                        'Realizar una sesión simbólica de recreación sin costo (si es aplicable y deseado).',
                    ]],
                ],
            ]]],
        ];

        $clauses[] = [
            'title' => 'Cláusula sobre el uso de luces láser en eventos',
            'separator' => ': ',
            'blocks' => [
                $paragraph("{$who['The']} reconoce y acepta que el uso de luces láser durante el evento puede causar daños permanentes al sensor y otros componentes del equipo fotográfico y de video utilizado por {$studio}."),
                $paragraph("Por lo anterior, {$who['the']} se compromete a evitar la presencia y utilización de láseres de cualquier tipo. En caso de que, pese a esta advertencia, se utilicen láseres durante el evento y ello ocasione daños al equipo, {$who['the']} acepta asumir la responsabilidad económica correspondiente a la reparación o sustitución del equipo afectado."),
            ],
        ];

        if ($data['options']['referralProgram']) {
            $ten = (int) round($p['totalCents'] * 0.1);
            $clauses[] = [
                'title' => 'PROGRAMA DE BENEFICIOS “CLIENTE AK”:',
                'separator' => ' – ',
                'blocks' => [['type' => 'list', 'style' => 'number', 'items' => [
                    ['text' => "**Código de cliente:** Al formalizar el presente contrato con el primer pago, {$studio} asignará a {$client} un código de cliente personal (**{$data['client']['code']}**), que servirá para registrar sus recomendaciones y acceder a los beneficios de esta cláusula."],
                    ['text' => "**Beneficio por recomendación antes del evento:** Si antes de la fecha de su evento {$who['the']} recomienda a una nueva persona y esta contrata cualquier paquete de {$studio} mencionando el código de cliente, {$who['the']} recibirá un **10% de descuento sobre el precio original de su paquete ({$soles($ten)})**, que se descontará del saldo final. El beneficio se hará efectivo siempre y cuando el nuevo cliente firme su contrato y abone su adelanto. Este beneficio es acumulable hasta por **2 recomendaciones (20%, equivalente a {$soles($ten * 2)})**."],
                    ['text' => "**Recomendaciones después del evento:** Las recomendaciones que se concreten después de realizado el evento se convertirán en un **crédito del 10%** para el próximo servicio que contrate {$who['the']}."],
                    ['text' => '**Beneficio para el recomendado:** El nuevo cliente que contrate utilizando el código de cliente recibirá un **5% de descuento** en su paquete.'],
                    [
                        'text' => "**Descuento por fidelidad:** Con su código de cliente, {$who['the']} obtendrá descuentos en futuros servicios contratados con {$studio} (sesiones de embarazo, aniversario, bautizo, cumpleaños, eventos familiares, entre otros):",
                        'sub' => ['style' => 'circle', 'items' => [
                            'Segundo servicio: **10% de descuento**.',
                            'Tercer servicio en adelante: **15% de descuento**, siempre que se contrate el paquete medio o uno superior. En caso de contratar el paquete básico, se aplicará el 10% de descuento.',
                        ]],
                    ],
                    ['text' => '**Condiciones:** Los descuentos se aplican sobre el precio vigente del servicio al momento de la contratación y no incluyen los precios del traslado. No son canjeables por dinero ni acumulables con otras promociones. El código de cliente tendrá una vigencia de 1 año desde la fecha del evento y se renovará con cada nuevo servicio contratado.'],
                ]]],
            ];
        }

        $extra = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $data['options']['extraClauses'] ?? ''))));
        if ($extra) {
            $clauses[] = ['title' => 'CLÁUSULAS ADICIONALES:', 'separator' => ' – ', 'blocks' => array_map($paragraph, $extra)];
        }

        $clauses[] = ['blocks' => [
            $paragraph("El presente contrato de prestación de servicios es validado tanto por {$rep}, representante de {$studio}, y {$client}. La aceptación de las condiciones del contrato se realizará de manera virtual y al hacer la primera transferencia, quedando un respaldo en cada una de las partes."),
        ]];

        foreach ($clauses as $i => &$clause) {
            $clause = ['ordinal' => self::ORDINALS[$i] ?? 'CLÁUSULA '.($i + 1)] + $clause;
        }

        return $clauses;
    }

    /** Párrafo de apertura ("En Perú, con fecha…"). */
    public static function opening(array $data): string
    {
        $repDoc = $data['studio']['representativeDocument'] ?: '________';
        $clientDoc = $data['client']['document'] ?: '________';
        $rep = $data['studio']['representative'] ?: '________________';

        return "En {$data['place']}, con fecha ".self::longDate($data['contractDate']).", por una parte, **{$rep} con DNI {$repDoc}**, en representación de **“{$data['studio']['name']}”** y **{$data['client']['name']} con DNI {$clientDoc}**, han convenido el presente contrato de prestación de servicios de fotografía y video para el siguiente evento:";
    }

    /** "Horario de cobertura: 5 horas (de 16:00 a 21:00)" o con líneas para llenar. */
    public static function coverageLine(array $event): string
    {
        return "Horario de cobertura: {$event['coverage']} (de ".($event['startTime'] ?: '________').' a '.($event['endTime'] ?: '________').')';
    }

    /** Código Cliente AK: (2026, 1) → "AK-2026-001". */
    public static function clientCode(int $year, int $sequence): string
    {
        return sprintf('AK-%d-%03d', $year, $sequence);
    }

    /** Código del contrato: (2026, 1) → "AK-CTR-2026-0001". */
    public static function contractCode(int $year, int $sequence): string
    {
        return sprintf('AK-CTR-%d-%04d', $year, $sequence);
    }

    /**
     * Frases por defecto según el tipo de evento ("los novios", "su matrimonio").
     *
     * @return array{protagonists: string, occasion: string}
     */
    public static function defaultsFor(string $eventType, string $treatment): array
    {
        $t = mb_strtolower($eventType);

        return match (true) {
            (bool) preg_match('/boda|matrimonio|preboda/u', $t) => ['protagonists' => 'los novios', 'occasion' => 'su matrimonio'],
            (bool) preg_match('/quince/u', $t) => ['protagonists' => 'la quinceañera y su familia', 'occasion' => 'sus quince años'],
            (bool) preg_match('/bautiz/u', $t) => ['protagonists' => 'la familia', 'occasion' => 'el bautizo'],
            (bool) preg_match('/promoci|gradu/u', $t) => ['protagonists' => 'los alumnos y sus familias', 'occasion' => 'su promoción'],
            // Genérico: el nombre del servicio suele estar en plural ("Eventos", "Sesiones…").
            default => ['protagonists' => self::party($treatment)['the'], 'occasion' => (str_ends_with($t, 's') || str_contains($t, ' ')) ? 'su evento' : "su {$t}"],
        };
    }
}
