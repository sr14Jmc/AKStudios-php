{{--
    Constancia de pago o reembolso (SPEC cap. 13 y 40.2), tamaño A5.
    Es un documento interno de control: NO es boleta ni factura electrónica
    (cap. 13.6), y así lo dice. Un movimiento anulado lleva el sello ANULADO.
    Variable: $d (la arma DocumentService::receipt). Traslado de ReceiptDocument.tsx.
--}}
@use('App\Services\PdfService')
@php
    $soles = fn ($c) => $c === null ? '—' : \App\Support\Ui::soles($c);
    $site = $d['site'];
    $refund = $d['kind'] === 'reembolso';
    $title = $refund ? 'Constancia de reembolso' : 'Constancia de pago';
    $method = \App\Domain\Payments::METHOD_LABELS[$d['method']] ?? $d['method'];
    $kind = \App\Domain\Payments::KIND_LABELS[$d['kind']];
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $title }} {{ $d['number'] }} — {{ $site['name'] }}</title>
    @include('pdf.partials.base')
    <style>
        @page { margin-top: 26pt; margin-right: 30pt; margin-bottom: 66pt; margin-left: 30pt; size: A5 portrait; }
        .watermark { position: fixed; width: 230pt; right: -60pt; bottom: 10pt; opacity: 0.035; }
        .footer { position: fixed; left: 0; right: 0; bottom: -44pt; border-top: 0.6pt solid #E6DFD1; padding-top: 6pt; }
        body { line-height: 1.2; }
        .amounts td { padding: 1pt 0; }
        .info { border: 0.8pt solid #E6DFD1; border-radius: 8pt; padding: 7pt 12pt 5pt; margin-bottom: 7pt; }
        .info td { padding-bottom: 2pt; }
        .info td.label { width: 92pt; font-size: 8pt; color: #6E6A63; padding-top: 1pt; }
    </style>
</head>
<body>
    <img class="watermark" src="{{ PdfService::asset('brand/isotipo-negro.png') }}" alt="">

    <table style="width: 100%;"><tr>
        <td style="vertical-align: bottom;"><img src="{{ PdfService::asset('brand/logo-horizontal-negro.png') }}" style="width: 118pt;" alt="{{ $site['name'] }}"></td>
        <td class="right" style="vertical-align: bottom;">
            <div class="eyebrow">{{ $title }}</div>
            <div class="display" style="font-size: 15pt; color: #121923; margin-top: 3pt;">{{ $d['number'] }}</div>
            <div class="muted" style="font-size: 8.5pt; margin-top: 2pt;">Emitida el {{ $d['issuedOn'] }}</div>
        </td>
    </tr></table>
    <div style="height: 2pt; background: #C99A3E; margin: 10pt 0;"></div>

    <div class="center" style="margin-bottom: 10pt;">
        <div class="eyebrow">{{ $refund ? 'Monto devuelto' : 'Monto recibido' }}</div>
        <div class="display" style="font-size: 24pt; margin-top: 2pt; color: {{ $refund ? '#B42318' : '#121923' }};">{{ $refund ? '−' : '' }}{{ $soles($d['amountCents']) }}</div>
        <div class="muted" style="font-size: 8.5pt; margin-top: 2pt;">{{ $kind }} por {{ $method }} el {{ $d['paidOn'] }}{{ $d['operationNumber'] ? ' · Operación '.$d['operationNumber'] : '' }}</div>
    </div>

    @if ($d['voided'])
        <div class="center" style="border: 2pt solid #B42318; border-radius: 6pt; padding: 6pt; margin-bottom: 10pt;">
            <div class="bold" style="color: #B42318; font-size: 14pt; letter-spacing: 3pt;">ANULADO</div>
            @if ($d['voided']['reason'])<div style="color: #B42318; font-size: 8pt; margin-top: 2pt;">Motivo: {{ $d['voided']['reason'] }}</div>@endif
        </div>
    @endif

    <div class="info">
        <div class="eyebrow" style="margin-bottom: 4pt;">Cliente</div>
        <table style="width: 100%;">
            <tr><td class="label">Nombre</td><td>{{ $d['client']['name'] }}</td></tr>
            <tr><td class="label">WhatsApp</td><td>{{ $d['client']['phone'] }}</td></tr>
        </table>
    </div>
    <div class="info">
        <div class="eyebrow" style="margin-bottom: 4pt;">Reserva</div>
        <table style="width: 100%;">
            <tr><td class="label">Código</td><td>{{ $d['reservation']['code'] }}</td></tr>
            @if ($d['reservation']['service'])<tr><td class="label">Servicio</td><td>{{ $d['reservation']['service'] }}</td></tr>@endif
            <tr><td class="label">Fecha del evento</td><td>{{ $d['reservation']['eventDate'] }}</td></tr>
        </table>
    </div>

    <div style="background: #F8F5EE; border-radius: 8pt; padding: 8pt 12pt; margin-top: 2pt;">
        <div class="eyebrow" style="margin-bottom: 6pt;">Estado de cuenta a la fecha</div>
        <table class="amounts">
            <tr><td>Precio acordado</td><td class="amount">{{ $soles($d['totals']['totalCents']) }}</td></tr>
            <tr><td>Pagado hasta esta constancia</td><td class="amount">{{ $soles($d['totals']['paidToDateCents']) }}</td></tr>
            <tr><td colspan="2"><div class="rule" style="margin: 4pt 0;"></div></td></tr>
            <tr class="bold" style="font-size: 11pt;"><td>Saldo pendiente</td><td class="amount">{{ $soles($d['totals']['balanceCents']) }}</td></tr>
        </table>
    </div>

    @if ($d['note'])<p style="font-size: 8.5pt; margin-top: 8pt;">Nota: {{ $d['note'] }}</p>@endif
    <p class="muted center" style="font-size: 7.5pt; margin-top: 8pt;">{{ $d['registeredBy'] ? 'Registrado por '.$d['registeredBy'].'. ' : '' }}Documento interno de control de pagos; no es boleta ni factura electrónica.</p>

    <div class="footer">
        <div class="italic-gold gold-dark" style="font-size: 8.5pt;">{{ $site['motto'] }}</div>
        <div class="muted" style="font-size: 7.5pt; margin-top: 2pt;">{{ $site['name'] }} · {{ $site['city'] }} · {{ collect($site['phones'])->pluck('display')->join('  ·  ') }} · {{ $site['email'] }}</div>
    </div>
</body>
</html>
