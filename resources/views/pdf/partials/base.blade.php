{{--
    Base común de los PDF: tipografías de la marca y paleta de los catálogos
    (azul noche, crema y dorado). Se incluye dentro de <head>.
    dompdf no entiende flexbox: las filas se arman con tablas o posiciones.
--}}
@php
    $font = fn (string $file) => \App\Services\PdfService::asset('fonts/'.$file.'.ttf');
@endphp
<style>
    @font-face { font-family: 'Inter'; font-weight: normal; font-style: normal; src: url('{{ $font('inter-latin-400-normal') }}') format('truetype'); }
    @font-face { font-family: 'Inter'; font-weight: bold; font-style: normal; src: url('{{ $font('inter-latin-700-normal') }}') format('truetype'); }
    @font-face { font-family: 'Inter'; font-weight: normal; font-style: italic; src: url('{{ $font('inter-latin-400-italic') }}') format('truetype'); }
    @font-face { font-family: 'Inter'; font-weight: bold; font-style: italic; src: url('{{ $font('inter-latin-700-italic') }}') format('truetype'); }
    @font-face { font-family: 'Inter Semi'; font-weight: normal; font-style: normal; src: url('{{ $font('inter-latin-600-normal') }}') format('truetype'); }
    @font-face { font-family: 'Playfair'; font-weight: normal; font-style: normal; src: url('{{ $font('playfair-display-latin-400-normal') }}') format('truetype'); }
    @font-face { font-family: 'Playfair'; font-weight: bold; font-style: normal; src: url('{{ $font('playfair-display-latin-700-normal') }}') format('truetype'); }
    @font-face { font-family: 'Playfair'; font-weight: normal; font-style: italic; src: url('{{ $font('playfair-display-latin-400-italic') }}') format('truetype'); }
    @font-face { font-family: 'Playfair'; font-weight: bold; font-style: italic; src: url('{{ $font('playfair-display-latin-700-italic') }}') format('truetype'); }

    body { margin: 0; padding: 0; }
    body * { margin: 0; padding: 0; }
    body { font-family: 'Inter'; font-size: 9.5pt; color: #1F2430; line-height: 1.3; }
    table { border-collapse: collapse; }
    td { vertical-align: top; }
    .display { font-family: 'Playfair'; font-weight: bold; }
    .italic-gold { font-family: 'Playfair'; font-style: italic; }
    .eyebrow { font-size: 7.5pt; font-weight: bold; letter-spacing: 2pt; text-transform: uppercase; color: #B0842C; }
    .muted { color: #6E6A63; }
    .gold { color: #C99A3E; }
    .gold-dark { color: #B0842C; }
    .white { color: #FFFFFF; }
    .on-dark { color: #C9CDD3; }
    .bold { font-weight: bold; }
    .semi { font-family: 'Inter Semi'; }
    .right { text-align: right; }
    .center { text-align: center; }
    .rule { height: 0.6pt; background: #E6DFD1; }
    .amounts { width: 100%; }
    .amounts td { padding: 1.5pt 0; }
    .amounts td.amount { text-align: right; white-space: nowrap; padding-left: 6pt; }
</style>
