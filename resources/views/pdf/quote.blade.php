{{--
    PDF de una cotización (SPEC cap. 12.5 y 40.2), A4 horizontal, con el
    diseño de los catálogos de la marca (azul noche, crema y dorado):
    1. Portada: para quién es, el evento, desde cuánto y hasta cuándo vale.
    2. Resumen de alternativas (solo si hay más de una).
    3. Una página por alternativa: qué incluye, inversión, adelanto y saldo.
    4. Reserva y condiciones. 5. Cierre con WhatsApp, web y redes.
    Los importes salen tal cual se guardaron; nada se recalcula aquí.
    Variable: $d (la arma DocumentService::quote). Traslado de QuoteDocument.tsx.
--}}
@use('App\Services\PdfService')
@php
    $soles = fn ($c) => $c === null ? '—' : \App\Support\Ui::soles($c);
    $site = $d['site'];
    $options = $d['options'];
    $many = count($options) > 1;
    $firstName = explode(' ', trim($d['client']['name']))[0];
    $priced = array_values(array_filter(array_column($options, 'totalCents'), fn ($v) => $v !== null));
    $from = $priced ? min($priced) : null;
    $logoWhite = PdfService::asset('brand/logo-horizontal-blanco.png');
    $logoBlack = PdfService::asset('brand/logo-horizontal-negro.png');
    // Número real de página: portada (1), resumen (2, si hay varias alternativas) y luego las alternativas.
    $firstOptionPage = $many ? 3 : 2;
    $type = mb_strtolower($d['event']['type']);
    $place = collect([$d['event']['location'], $d['event']['guests'] ? $d['event']['guests'].' invitados aprox.' : null])->filter()->join(' · ');
    $handle = fn (string $url) => '@'.ltrim(basename(rtrim($url, '/')), '@');
    $percents = array_values(array_unique(array_column($options, 'depositPercent')));
    $depositText = count($percents) === 1 ? $percents[0].' %' : 'indicado en cada alternativa';
    $balanceText = count($percents) === 1 ? (100 - $percents[0]).' %' : 'restante';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Cotización {{ $d['code'] }} — {{ $site['name'] }}</title>
    @include('pdf.partials.base')
    <style>
        @page { margin: 0; size: A4 landscape; }
        .page { position: relative; width: 842pt; height: 594pt; overflow: hidden; page-break-after: always; }
        .page.last { page-break-after: auto; }
        .dark { background: #121923; color: #C9CDD3; }
        .cream { background: #F8F5EE; }
        .stripe-left { position: absolute; top: 0; bottom: 0; left: 0; width: 14pt; background: #C99A3E; }
        .stripe-top { position: absolute; top: 0; left: 0; right: 0; height: 9pt; background: #C99A3E; }
        .aperture { position: absolute; top: 0; left: 0; width: 842pt; height: 594pt; }
        .dark-inner { position: absolute; top: 48pt; left: 62pt; right: 50pt; }
        .cream-inner { position: absolute; top: 40pt; left: 50pt; right: 50pt; }
        .dark-footer { position: absolute; right: 50pt; bottom: 30pt; font-size: 7pt; letter-spacing: 2.4pt; color: #8A8F97; text-transform: uppercase; }
        .cream-footer { position: absolute; left: 50pt; width: 742pt; bottom: 26pt; border-top: 0.6pt solid #E6DFD1; padding-top: 7pt; }
        .cream-footer td { font-size: 6.8pt; letter-spacing: 2pt; color: #6E6A63; text-transform: uppercase; }
        .title-1 { font-family: 'Playfair'; font-weight: bold; line-height: 1.05; }
        .title-2 { font-family: 'Playfair'; font-style: italic; line-height: 1.1; }
        .pill { display: inline-block; background: #1C2631; border-radius: 14pt; padding: 6pt 14pt; margin-right: 10pt; font-size: 7.5pt; font-weight: bold; letter-spacing: 1.6pt; color: #FFFFFF; text-transform: uppercase; }
        .card-wrap { background: #C99A3E; border-radius: 12pt; padding-top: 4pt; }
        .card-wrap.dark-accent { background: #121923; }
        .card { background: #FFFFFF; border-radius: 10pt 10pt 12pt 12pt; padding: 14pt 20pt 16pt; }
        .tag { display: inline-block; background: #F2E7D6; border-radius: 12pt; padding: 5pt 14pt; font-size: 7.5pt; font-weight: bold; letter-spacing: 1.4pt; color: #B0842C; text-transform: uppercase; }
        .invest { background: #121923; border-radius: 12pt; padding: 14pt 20pt; }
        .accepted { background: #C99A3E; color: #121923; border-radius: 6pt; padding: 1pt 5pt; font-size: 6.5pt; font-weight: bold; }
        .bullet { width: 100%; margin-bottom: 4pt; }
        .bullet td.dot { width: 12pt; padding-top: 4pt; }
        .bullet td.dot span { display: block; width: 4pt; height: 4pt; border-radius: 2pt; background: #C99A3E; }
        .note { border-radius: 10pt; padding: 10pt 18pt; margin-top: 12pt; font-size: 8.6pt; line-height: 1.4; }
        .step { width: 100%; margin-bottom: 10pt; }
        .step td.n { width: 30pt; }
        .step td.n span { display: block; width: 22pt; height: 16pt; padding-top: 6pt; border-radius: 6pt; background: #121923; color: #C99A3E; font-size: 9pt; font-weight: bold; text-align: center; line-height: 1; }
    </style>
</head>
<body>

{{-- 1. Portada --}}
<div class="page dark">
    <img class="aperture" src="{{ PdfService::aperture(700, 290) }}" alt="">
    <div class="stripe-left"></div>
    <div class="dark-inner">
        <img src="{{ $logoWhite }}" style="width: 205pt;" alt="{{ $site['name'] }}">
        <div style="margin-top: 52pt; width: 470pt;">
            <div class="eyebrow gold">Propuesta personalizada · {{ $d['code'] }}</div>
            <div class="title-1 white" style="font-size: 50pt; margin-top: 12pt;">{{ $d['event']['type'] }}</div>
            <div class="title-2 gold" style="font-size: 46pt;">para {{ $firstName }}.</div>
            <p style="font-size: 11pt; line-height: 1.5; margin-top: 14pt;">
                Gracias por pensar en nosotros para un momento tan especial.
                {{ $many ? 'Preparamos '.count($options).' alternativas para que elijan la que mejor se adapte a lo que sueñan.' : 'Preparamos esta propuesta pensando en lo que nos contaron.' }}
            </p>
            <div style="margin-top: 18pt;">
                @if ($from !== null)<span class="pill">{{ $many ? 'Alternativas desde' : 'Inversión' }} <span class="gold">{{ $soles($from) }}</span></span>@endif
                @if ($d['validUntil'])<span class="pill">Válida hasta <span class="gold">{{ $d['validUntil'] }}</span></span>@endif
            </div>
        </div>
    </div>
    <table style="position: absolute; left: 62pt; top: 488pt;">
        <tr>
            @foreach ([['Preparada para', $d['client']['name'], $d['client']['phone']], ['Evento', $d['event']['date'], $place ?: null], ['Emitida', $d['issuedOn'], 'Código '.$d['code']]] as [$label, $main, $sub])
                <td style="width: 205pt; padding-right: 14pt;">
                    <div class="eyebrow gold" style="font-size: 6.8pt;">{{ $label }}</div>
                    <div class="semi white" style="font-size: 10.5pt; margin-top: 5pt;">{{ $main }}</div>
                    @if ($sub)<div style="font-size: 8.5pt; margin-top: 2pt;">{{ $sub }}</div>@endif
                </td>
            @endforeach
        </tr>
    </table>
    <div class="dark-footer">{{ $site['name'] }} · {{ $site['tagline'] }}</div>
</div>

{{-- 2. Resumen de alternativas --}}
@if ($many)
    @php $width = [2 => 340, 3 => 228, 4 => 168][count($options)]; @endphp
    <div class="page dark">
        <img class="aperture" src="{{ PdfService::aperture(760, 130, 0.85) }}" alt="">
        <div class="stripe-left"></div>
        <div class="dark-inner">
            <div class="eyebrow gold">01 / Sus alternativas</div>
            <div class="title-1 white" style="font-size: 42pt; margin-top: 12pt;">{{ count($options) }} formas de</div>
            <div class="title-2 gold" style="font-size: 39pt;">vivir su día.</div>
            <p style="font-size: 10.5pt; line-height: 1.5; margin-top: 12pt; width: 520pt;">Compárenlas aquí; en las páginas siguientes está el detalle de cada una: qué incluye, la inversión y cómo separar la fecha.</p>
            <table style="margin-top: 34pt;">
                <tr>
                    @foreach ($options as $i => $o)
                        <td style="width: {{ $width }}pt; padding-right: {{ $i < count($options) - 1 ? 14 : 0 }}pt;">
                            <div style="background: #F8F5EE; border-radius: 12pt; border-top: 4pt solid #C99A3E; padding: 14pt 18pt 16pt;">
                                <table style="width: 100%;"><tr>
                                    <td class="eyebrow" style="font-size: 6.8pt;">{{ $o['label'] }}</td>
                                    <td class="right">@if ($o['id'] === $d['acceptedOptionId'])<span class="accepted">ACEPTADA</span>@endif</td>
                                </tr></table>
                                <div class="display" style="font-size: 14pt; color: #121923; margin-top: 6pt; height: 36pt;">{{ $o['packageName'] }}</div>
                                <div class="display gold-dark" style="font-size: 24pt; margin-top: 2pt;">{{ $o['totalCents'] === null ? 'A medida' : $soles($o['totalCents']) }}</div>
                                @if (($o['regularPriceCents'] ?? null) && $o['packagePriceCents'] !== null && $o['regularPriceCents'] > $o['packagePriceCents'])
                                    <div class="muted" style="font-size: 8pt; text-decoration: line-through;">Paquete antes {{ $soles($o['regularPriceCents']) }}</div>
                                @endif
                                <div class="rule" style="margin: 10pt 0;"></div>
                                <div style="font-size: 8.5pt; color: #1F2430; line-height: 1.4;">{{ collect([$o['duration'] ?? null, ($o['delivery'] ?? null) ? 'Entrega '.$o['delivery'] : null])->filter()->join(' · ') ?: 'Detalle en su página' }}</div>
                                @if ($o['depositCents'] !== null)
                                    <div class="muted" style="font-size: 8pt; margin-top: 4pt;">Separa con {{ $soles($o['depositCents']) }} ({{ $o['depositPercent'] }} %)</div>
                                @endif
                            </div>
                        </td>
                    @endforeach
                </tr>
            </table>
        </div>
        <div class="dark-footer">{{ $site['name'] }} · Sus alternativas</div>
    </div>
@endif

{{-- 3. Una página por alternativa --}}
@foreach ($options as $i => $o)
    @php
        $accepted = $o['id'] === $d['acceptedOptionId'];
        $balance = $o['totalCents'] !== null && $o['depositCents'] !== null ? $o['totalCents'] - $o['depositCents'] : null;
        $onSale = ($o['regularPriceCents'] ?? null) !== null && $o['packagePriceCents'] !== null && $o['regularPriceCents'] > $o['packagePriceCents'];
        $facts = collect([$o['duration'] ?? null, ($o['delivery'] ?? null) ? 'Entrega '.$o['delivery'] : null])->filter()->join(' · ');
        $deliverables = $o['deliverables'] ?? [];
    @endphp
    <div class="page cream">
        <div class="stripe-top"></div>
        <div class="cream-inner">
            <table style="width: 100%;"><tr>
                <td><img src="{{ $logoBlack }}" style="width: 140pt;" alt="{{ $site['name'] }}"></td>
                <td class="right eyebrow">{{ $many ? $o['label'].' · '.$d['code'] : 'Propuesta · '.$d['code'] }}</td>
            </tr></table>
            <div class="rule" style="margin: 12pt 0 16pt;"></div>

            <table style="width: 100%;"><tr>
                <td style="width: 470pt; padding-right: 20pt;">
                    @if ($o['categoryName'] ?? null)<div class="eyebrow">{{ $o['categoryName'] }}</div>@endif
                    <div class="display" style="font-size: 32pt; line-height: 1.1; color: #121923; margin-top: 4pt;">{{ $o['packageName'] }}</div>
                    <div class="muted" style="font-size: 10pt; margin-top: 6pt; line-height: 1.4;">Para su {{ $type }} del {{ $d['event']['date'] }}{{ $d['event']['location'] ? ', en '.$d['event']['location'] : '' }}.</div>
                    @if ($facts)<div style="margin-top: 12pt;"><span class="tag">{{ $facts }}</span></div>@endif
                </td>
                <td style="width: 250pt;">
                    <div class="invest">
                        <table style="width: 100%;"><tr>
                            <td class="eyebrow gold" style="font-size: 7pt;">Inversión</td>
                            <td class="right">@if ($accepted)<span class="accepted">ACEPTADA</span>@endif</td>
                        </tr></table>
                        <div class="display white right" style="font-size: {{ $o['totalCents'] === null ? 24 : 32 }}pt; margin-top: 6pt;">{{ $o['totalCents'] === null ? 'A coordinar' : $soles($o['totalCents']) }}</div>
                        @if ($o['depositCents'] !== null)
                            <table class="amounts" style="border-top: 0.6pt solid #334050; margin-top: 8pt;">
                                <tr><td class="gold" style="padding-top: 8pt;">Adelanto para separar ({{ $o['depositPercent'] }} %)</td><td class="amount gold" style="padding-top: 8pt;">{{ $soles($o['depositCents']) }}</td></tr>
                                <tr><td class="on-dark">Saldo el día del evento</td><td class="amount on-dark">{{ $soles($balance) }}</td></tr>
                            </table>
                        @endif
                    </div>
                </td>
            </tr></table>

            <table style="width: 100%; margin-top: 18pt;"><tr>
                <td style="width: 56%; padding-right: 18pt;">
                    <div class="card-wrap"><div class="card" style="height: 185pt;">
                        <div class="eyebrow">Incluye</div>
                        <div class="rule" style="margin: 8pt 0 10pt;"></div>
                        @forelse (array_slice($deliverables, 0, 12) as $item)
                            <table class="bullet"><tr><td class="dot"><span></span></td><td style="font-size: 9.5pt; line-height: 1.35;">{{ $item }}</td></tr></table>
                        @empty
                            <p class="muted" style="font-size: 9.5pt; line-height: 1.4;">{{ $o['packageId'] ? 'El detalle completo de este paquete queda escrito en el contrato.' : 'El detalle de esta propuesta a medida se coordina con ustedes y queda escrito en el contrato.' }}</p>
                        @endforelse
                    </div></div>
                </td>
                <td style="width: 44%;">
                    <div class="card-wrap dark-accent"><div class="card" style="height: 185pt;">
                        <div class="eyebrow">Detalle de la inversión</div>
                        <div class="rule" style="margin: 8pt 0 10pt;"></div>
                        <table class="amounts" style="font-size: 9pt;">
                            @if ($onSale)<tr class="muted"><td>Precio regular del paquete</td><td class="amount">{{ $soles($o['regularPriceCents']) }}</td></tr>@endif
                            <tr><td>{{ $onSale ? 'Precio especial' : $o['packageName'] }}</td><td class="amount">{{ $o['packagePriceCents'] === null ? 'Por confirmar' : $soles($o['packagePriceCents']) }}</td></tr>
                            @foreach ($o['extras'] as $e)
                                <tr><td>+ {{ $e['name'] }}{{ $e['quantity'] > 1 ? ' × '.$e['quantity'] : '' }}</td><td class="amount">{{ $soles($e['unitPriceCents'] * $e['quantity']) }}</td></tr>
                            @endforeach
                            @if ($o['discountCents'] > 0)<tr class="gold-dark"><td>Descuento</td><td class="amount">−{{ $soles($o['discountCents']) }}</td></tr>@endif
                            <tr><td colspan="2"><div class="rule" style="margin: 5pt 0;"></div></td></tr>
                            <tr class="bold" style="font-size: 11pt;"><td>Total</td><td class="amount">{{ $o['totalCents'] === null ? 'A coordinar' : $soles($o['totalCents']) }}</td></tr>
                        </table>
                        @if ($onSale)
                            <div class="semi gold-dark" style="font-size: 8pt; margin-top: 4pt;">Ahorran {{ $soles($o['regularPriceCents'] - $o['packagePriceCents'] + $o['discountCents']) }} frente al precio regular.</div>
                        @endif
                    </div></div>
                </td>
            </tr></table>

            <div class="note" style="background: #F2E7D6;">
                <span class="bold gold">{{ ($o['note'] ?? null) ? 'NOTA' : 'IMPORTANTE' }}</span>
                {{ collect([$o['note'] ?? null, ($o['delivery'] ?? null) ? 'Entrega máxima: '.$o['delivery'] : null, 'La movilidad fuera de la ciudad se cotiza aparte, según ubicación.'])->filter()->join('  ·  ') }}
            </div>
        </div>
        <table class="cream-footer"><tr>
            <td class="bold" style="width: 200pt;">{{ $site['name'] }}</td>
            <td class="center">{{ $many ? 'Alternativa '.($i + 1).' de '.count($options) : 'Su propuesta' }}</td>
            <td class="right bold gold-dark" style="width: 200pt; font-size: 7.5pt; letter-spacing: 0;">{{ str_pad((string) ($firstOptionPage + $i), 2, '0', STR_PAD_LEFT) }}</td>
        </tr></table>
    </div>
@endforeach

{{-- 4. Reserva y condiciones --}}
<div class="page cream">
    <div class="stripe-top"></div>
    <div class="cream-inner">
        <div class="eyebrow">{{ str_pad((string) ($many ? 2 : 1), 2, '0', STR_PAD_LEFT) }} / Información importante</div>
        <div class="display" style="font-size: 30pt; color: #121923; margin-top: 6pt;">Reserva y condiciones</div>
        <div class="muted" style="font-size: 10pt; margin-top: 4pt;">Información clara para planificar con tranquilidad.</div>
        <table style="width: 100%; margin-top: 18pt;"><tr>
            <td style="width: 35%; padding-right: 14pt;">
                <div class="card-wrap"><div class="card" style="height: 250pt;">
                    <div class="eyebrow">Cómo reservar</div>
                    <div style="margin-top: 12pt;">
                        @foreach ([
                            [$many ? 'Elijan su alternativa' : 'Confirmen la propuesta', 'Respondan por WhatsApp con el código '.$d['code'].'.'],
                            ['Adelanto del '.$depositText, 'Se abona para separar y confirmar la fecha. Esta cotización por sí sola no reserva la fecha.'],
                            ['Contrato escrito', 'Fecha, horarios, entregables y condiciones quedan por escrito.'],
                            ['Saldo del '.$balanceText, 'Se paga el día de la cobertura o de la sesión.'],
                        ] as $n => [$title, $text])
                            <table class="step"><tr>
                                <td class="n"><span>{{ $n + 1 }}</span></td>
                                <td><div class="bold" style="font-size: 9.5pt; color: #121923;">{{ $title }}</div><div class="muted" style="font-size: 8.3pt; line-height: 1.4; margin-top: 1pt;">{{ $text }}</div></td>
                            </tr></table>
                        @endforeach
                    </div>
                </div></div>
            </td>
            <td style="width: 35%; padding-right: 14pt;">
                <div class="card-wrap"><div class="card" style="height: 250pt;">
                    <div class="eyebrow">Condiciones</div>
                    <div style="margin-top: 12pt;">
                        @foreach ([
                            $d['validUntil'] ? 'Precios válidos hasta el '.$d['validUntil'].'; luego pueden actualizarse.' : 'Precios sujetos a disponibilidad de la fecha.',
                            'Reserva sujeta a disponibilidad: la fecha se confirma al recibir el adelanto.',
                            'La movilidad o desplazamiento se cotiza aparte, según ubicación.',
                            'Las tomas con dron dependen de permisos, clima y condiciones de seguridad.',
                            'Las entregas se cuentan en días hábiles, según cada paquete.',
                            'Horas extra, impresiones y photobooks adicionales se cotizan aparte.',
                        ] as $item)
                            <table class="bullet"><tr><td class="dot"><span></span></td><td style="font-size: 8.6pt; line-height: 1.35;">{{ $item }}</td></tr></table>
                        @endforeach
                    </div>
                </div></div>
            </td>
            <td style="width: 30%;">
                <div class="card-wrap dark-accent"><div class="card" style="height: 250pt;">
                    <div class="eyebrow">Medios de pago</div>
                    <div style="margin-top: 12pt;">
                        @foreach (['Efectivo', 'Transferencia bancaria', 'Yape'] as $m)
                            <div class="bold" style="font-size: 10pt; color: #121923; margin-bottom: 9pt;">{{ $m }}</div>
                        @endforeach
                        <p class="muted" style="font-size: 8.5pt; line-height: 1.45; margin-top: 4pt;">Los datos de pago se envían al confirmar. Envíen el comprobante por WhatsApp al <span class="bold" style="color: #121923;">{{ $site['phones'][0]['display'] ?? '' }}</span> indicando el código <span class="bold gold-dark">{{ $d['code'] }}</span>.</p>
                    </div>
                </div></div>
            </td>
        </tr></table>
        @if ($d['notes'])
            <div class="note" style="background: #F2E7D6;"><span class="bold gold">LO QUE NOS CONTARON:</span> {{ \Illuminate\Support\Str::limit($d['notes'], 400) }}</div>
        @endif
        <div class="note white" style="background: #121923;"><span class="bold gold">¿BUSCAN ALGO DISTINTO?</span> También elaboramos propuestas personalizadas según su presupuesto y necesidades.</div>
    </div>
    <table class="cream-footer"><tr>
        <td class="bold" style="width: 200pt;">{{ $site['name'] }}</td>
        <td class="center">Reserva y condiciones</td>
        <td class="right bold gold-dark" style="width: 200pt; font-size: 7.5pt; letter-spacing: 0;">{{ str_pad((string) ($firstOptionPage + count($options)), 2, '0', STR_PAD_LEFT) }}</td>
    </tr></table>
</div>

{{-- 5. Cierre --}}
@php
    $socials = collect(['Instagram' => $site['socials']['instagram'] ?? '', 'Facebook' => $site['socials']['facebook'] ?? '', 'TikTok' => $site['socials']['tiktok'] ?? '', 'YouTube' => $site['socials']['youtube'] ?? ''])->filter();
    $web = preg_replace('#^https?://#', '', $d['webUrl']);
@endphp
<div class="page dark last">
    <img class="aperture" src="{{ PdfService::aperture(735, 300) }}" alt="">
    <div class="stripe-left"></div>
    <div class="dark-inner">
        <img src="{{ $logoWhite }}" style="width: 190pt;" alt="{{ $site['name'] }}">
        <div style="margin-top: 48pt; width: 470pt;">
            <div class="eyebrow gold">Su próximo recuerdo comienza aquí</div>
            <div class="title-1 white" style="font-size: 50pt; margin-top: 12pt;">Hablemos</div>
            <div class="title-2 gold" style="font-size: 46pt;">{{ mb_strlen($type) <= 22 ? 'de su '.$type.'.' : 'de su historia.' }}</div>
            <div style="height: 1pt; background: #C99A3E; width: 380pt; margin: 18pt 0;"></div>
            <div class="eyebrow gold" style="font-size: 7pt;">Reservas y consultas</div>
            <p class="white" style="font-size: 10.5pt; margin-top: 9pt;"><span class="bold">WhatsApp: </span>{{ collect($site['phones'])->pluck('display')->join('  |  ') }}</p>
            <p class="white" style="font-size: 10.5pt; margin-top: 5pt;"><span class="bold">Reservas: </span>{{ $web }}/reservar-sesion</p>
            <p class="white" style="font-size: 10.5pt; margin-top: 5pt;"><span class="bold">Correo: </span>{{ $site['email'] }}</p>
            @if ($socials->isNotEmpty())
                <p style="font-size: 9pt; margin-top: 12pt;">
                    @foreach ($socials as $name => $url){{ $loop->first ? '' : '  ·  ' }}{{ $name }} <span class="bold white">{{ $handle($url) }}</span>@endforeach
                </p>
            @endif
            <p class="italic-gold gold" style="font-size: 11pt; margin-top: 22pt;">{{ $site['motto'] }}</p>
        </div>
    </div>
    <div class="dark-footer">{{ $site['tagline'] }}</div>
</div>
</body>
</html>
