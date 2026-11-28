{{--
    PDF del contrato de prestación de servicios (SPEC cap. 14), con la misma
    estructura del contrato que el estudio usa hoy:
    1. Portada: título, logo y datos de contacto del estudio y del equipo.
    2. "CONTRATO DE PRESTACIÓN DE SERVICIOS": apertura con las partes, cuadro
       del evento, cláusulas numeradas (Domain\Contracts) y firmas.
    A4 vertical, logo pequeño arriba y lema al pie en todas las hojas. Si está
    aceptado, el pie lleva la fecha y el código de verificación; si está
    anulado, un sello "ANULADO".
    El código y "página n/total" del pie los dibuja PdfService (pageFooter).
    Variables: $c (Contract), $d (sus datos). Traslado de ContractDocument.tsx.
--}}
@use('App\Domain\Contracts')
@use('App\Services\PdfService')
@php
    $s = $d['studio'];
    /** Texto con marcas → HTML: ***negrita cursiva***, **negrita**, __cursiva__ (lo demás escapado). */
    $rich = function (string $text): string {
        $parts = preg_split('/(\*\*\*[^*]+\*\*\*|\*\*[^*]+\*\*|__[^_]+__)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        return implode('', array_map(function ($p) {
            if (str_starts_with($p, '***')) return '<b><i>'.e(substr($p, 3, -3)).'</i></b>';
            if (str_starts_with($p, '**')) return '<b>'.e(substr($p, 2, -2)).'</b>';
            if (str_starts_with($p, '__')) return '<i>'.e(substr($p, 2, -2)).'</i>';
            return e($p);
        }, $parts));
    };
    $rows = array_merge(['Fecha del evento: '.Contracts::shortDate($d['event']['date'])], $d['event']['details'], [Contracts::coverageLine($d['event'])]);
    $clauses = Contracts::clauses($d);
    $accepted = $c->accepted_at && $c->data_hash
        ? 'Aceptado el '.\App\Services\DocumentService::issuedOn($c->accepted_at).' · Verificación '.strtoupper(substr($c->data_hash, 0, 16))
        : '';
    $codeLine = $c->code.($c->version > 1 ? ' · v'.$c->version : '');
    $marker = fn (string $style, int $i) => match ($style) { 'number' => ($i + 1).'.', 'letter' => chr(97 + $i).'.', 'circle' => 'o', default => '•' };
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Contrato {{ $c->code }} — {{ $d['client']['name'] }}</title>
    @include('pdf.partials.base')
    <style>
        @page { margin-top: 74pt; margin-right: 64pt; margin-bottom: 60pt; margin-left: 64pt; size: A4 portrait; }
        body { font-size: 9.6pt; }
        .logo { position: fixed; top: -48pt; left: -8pt; width: 112pt; }
        .footer { position: fixed; left: -8pt; right: -8pt; bottom: -38pt; }
        .void { position: fixed; top: 300pt; left: 40pt; font-size: 80pt; font-weight: bold; color: #B42318; opacity: 0.12; transform: rotate(-30deg); }
        p.j { text-align: justify; line-height: 1.45; margin-top: 5pt; }
        .clause { margin-top: 8pt; }
        .sub { font-weight: bold; margin-top: 7pt; }
        .item { width: 100%; margin-top: 2.5pt; page-break-inside: avoid; }
        .item td { line-height: 1.45; }
        .item td.mk { width: 14pt; }
        .item td.tx { text-align: justify; }
        .box { border: 0.8pt solid #1F2430; margin: 8pt 0 6pt; page-break-inside: avoid; }
        .box div { font-weight: bold; padding: 4pt 6pt; border-top: 0.8pt solid #1F2430; }
        .box div.first { border-top: 0; background: #EFEFEF; }
        .sign td { width: 46%; border-top: 1pt solid #1F2430; padding-top: 3pt; text-align: center; }
    </style>
</head>
<body>
    <img class="logo" src="{{ PdfService::asset('brand/logo-horizontal-negro.png') }}" alt="{{ $s['name'] }}">
    <div class="footer">
        <div class="center" style="font-size: 9pt;">{{ $s['tagline'] }}</div>
        <table style="width: 100%; margin-top: 4pt;"><tr>
            <td class="muted" style="font-size: 6.8pt;">{{ $accepted }}</td>
            <td></td>
        </tr></table>
    </div>
    @if ($c->status === 'anulado')<div class="void">ANULADO</div>@endif

    {{-- 1. Portada --}}
    <div style="page-break-after: always;">
        <div class="center" style="font-family: 'Playfair'; font-size: 19pt; margin-top: 26pt;">Contrato de Servicios de Fotografía y Video - {{ $s['name'] }}</div>
        <div class="center" style="margin-top: 70pt;"><img src="{{ PdfService::asset('brand/logo-horizontal-negro.png') }}" style="width: 280pt;" alt=""></div>
        <div class="center" style="margin-top: 90pt;">
            <div class="bold" style="font-size: 10.5pt;">Información de contacto {{ $s['name'] }}</div>
            @if ($s['address'])<div style="margin-top: 5pt;">Dirección: {{ $s['address'] }}</div>@endif
            @if ($s['phone'])<div style="margin-top: 2pt;">Teléfono/Celular: {{ $s['phone'] }}</div>@endif
            @if ($s['email'])<div style="margin-top: 2pt;">Mail: {{ $s['email'] }}</div>@endif
        </div>
        @if (count($s['contacts']) > 0)
            <div style="margin-top: 70pt;">
                <div class="bold" style="font-size: 10.5pt;">Equipo de contacto {{ $s['name'] }}</div>
                <table style="width: 100%; margin-top: 26pt;">
                    @foreach (array_chunk($s['contacts'], 2) as $pair)
                        <tr>
                            @foreach ($pair as $ct)
                                <td class="center" style="width: 50%; padding-bottom: 16pt;">
                                    <div class="bold">{{ $ct['name'] }}</div>
                                    @if ($ct['phone'] ?? '')<div style="margin-top: 4pt;">Teléfono/Celular: {{ $ct['phone'] }}</div>@endif
                                    @if ($ct['email'] ?? '')<div style="margin-top: 1pt;">Mail: {{ $ct['email'] }}</div>@endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </table>
            </div>
        @endif
    </div>

    {{-- 2. Contrato --}}
    <div class="bold center" style="font-size: 12pt; margin-bottom: 8pt;">CONTRATO DE PRESTACIÓN DE SERVICIOS</div>
    <p class="j" style="margin-top: 0;">{!! $rich(Contracts::opening($d)) !!}</p>

    <div class="box">
        @foreach (array_merge([$d['event']['title']], $rows) as $i => $row)
            <div class="{{ $i === 0 ? 'first' : '' }}">{{ $row }}</div>
        @endforeach
    </div>

    @foreach ($clauses as $clause)
        @php
            $blocks = $clause['blocks'];
            $inline = empty($clause['title']) && ($blocks[0]['type'] ?? null) === 'p';
        @endphp
        <div class="clause">
            @if (! empty($clause['title']))
                <div class="bold" style="page-break-after: avoid;">{{ $clause['ordinal'] }}{{ $clause['separator'] }}{{ $clause['title'] }}</div>
            @elseif ($inline)
                <p class="j" style="margin-top: 0;"><b>{{ $clause['ordinal'] }}: </b>{!! $rich($blocks[0]['text']) !!}</p>
                @php array_shift($blocks); @endphp
            @else
                <div class="bold">{{ $clause['ordinal'] }}:</div>
            @endif
            @foreach ($blocks as $b)
                @if ($b['type'] === 'p')
                    <p class="j">{!! $rich($b['text']) !!}</p>
                @elseif ($b['type'] === 'subheading')
                    <div class="sub">{{ $b['text'] }}</div>
                @else
                    <div style="margin-top: 3pt;">
                        @foreach ($b['items'] as $i => $item)
                            <table class="item" style="margin-left: 14pt; width: 94%;"><tr><td class="mk">{{ $marker($b['style'], $i) }}</td><td class="tx">{!! $rich($item['text']) !!}</td></tr></table>
                            @foreach ($item['sub']['items'] ?? [] as $j => $subText)
                                <table class="item" style="margin-left: 30pt; width: 90%;"><tr><td class="mk">{{ $marker($item['sub']['style'], $j) }}</td><td class="tx">{!! $rich($subText) !!}</td></tr></table>
                            @endforeach
                        @endforeach
                    </div>
                @endif
            @endforeach
        </div>
    @endforeach

    <table class="sign" style="width: 100%; margin-top: 56pt; page-break-inside: avoid;"><tr>
        <td>
            <div class="bold">{{ $s['representative'] ?: '________________' }}</div>
            <div>Representante de {{ $s['name'] }}</div>
            <div>DNI {{ $s['representativeDocument'] ?: '________' }}</div>
        </td>
        <td style="width: 8%; border-top: 0;"></td>
        <td>
            <div class="bold">{{ $d['client']['name'] }}</div>
            <div>DNI {{ $d['client']['document'] ?: '________' }}</div>
        </td>
    </tr></table>

</body>
</html>
