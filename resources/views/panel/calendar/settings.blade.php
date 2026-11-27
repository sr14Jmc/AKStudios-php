{{--
    Calendario y disponibilidad: jornada, separación entre actividades,
    cupos, anticipación, meses abiertos y días de trabajo, más la lista de
    próximos días bloqueados. La web usa estas reglas desde la siguiente visita.
    Traslado de AvailabilityView.tsx y AvailabilityForm.tsx.
--}}
@extends('layouts.panel', ['title' => 'Disponibilidad'])
@use('App\Support\Ui')

@section('content')
    @php
        $number = fn (string $name, string $label, string $hint, int $min = 0) => ['name' => $name, 'label' => $label, 'hint' => $hint, 'min' => $min];
        $workingDays = array_map('intval', old('workingDays', $rules['workingDays']));
    @endphp

    <x-panel.page-title title="Calendario y disponibilidad" description="Define jornadas, cupos y días de trabajo. El calendario de reservas de la web usa estas reglas.">
        <x-slot:back><x-panel.back-link :href="route('panel.calendar')">Calendario</x-panel.back-link></x-slot:back>
    </x-panel.page-title>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[1fr_340px]">
        <form method="POST" action="{{ route('panel.calendar.settings.save') }}" novalidate class="space-y-6">
            @csrf
            @method('PUT')
            <x-panel.card title="Jornada y separación entre actividades">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-panel.field label="Inicio habitual" name="dayStart" type="time" :value="$rules['dayStart']" />
                    <x-panel.field label="Fin habitual" name="dayEnd" type="time" :value="$rules['dayEnd']" />
                    <x-panel.field label="Preparación previa (minutos)" name="prepMinutes" type="number" min="0" :value="$rules['prepMinutes']" hint="Tiempo antes de cada actividad." />
                    <x-panel.field label="Cierre o traslado posterior (minutos)" name="wrapUpMinutes" type="number" min="0" :value="$rules['wrapUpMinutes']" hint="Tiempo después de cada actividad." />
                </div>
            </x-panel.card>
            <x-panel.card title="Cupos y plazos">
                <div class="grid gap-5 sm:grid-cols-2">
                    @foreach ([
                        $number('maxPerDay', 'Máximo de reservas por día', 'Al llegar a este número el día aparece «Ocupado».', 1),
                        $number('fewSpotsThreshold', 'Mostrar «Pocos cupos» cuando queden', 'Ej.: 1 = se avisa cuando queda el último cupo.'),
                        $number('recommendedNoticeDays', 'Anticipación recomendada (días)', 'Solo se muestra como aviso: el cliente puede elegir una fecha más cercana.'),
                        $number('minNoticeDays', 'Anticipación obligatoria (días)', '0 = se puede reservar el mismo día. Para cerrar días concretos, bloquéalos.'),
                        $number('monthsAhead', 'Meses abiertos hacia adelante', 'Hasta cuándo pueden elegir fecha.', 1),
                        $number('holdHours', 'Vigencia de una reserva provisional (horas)', 'Tiempo para registrar el adelanto.', 1),
                    ] as $f)
                        <x-panel.field :label="$f['label']" :name="$f['name']" type="number" inputmode="numeric" :min="$f['min']" :value="$rules[$f['name']]" :hint="$f['hint']" />
                    @endforeach
                </div>
            </x-panel.card>
            <x-panel.card title="Días de trabajo">
                <fieldset>
                    <legend class="sr-only">Días en que el estudio atiende</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach ([1, 2, 3, 4, 5, 6, 0] as $d)
                            <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-border px-3.5 py-2.5 text-sm has-[:checked]:border-primary has-[:checked]:bg-primary/10">
                                <input type="checkbox" name="workingDays[]" value="{{ $d }}" @checked(in_array($d, $workingDays, true)) class="size-4 accent-[var(--ak-primary)]">
                                {{ \App\Domain\Availability::WEEKDAY_NAMES[$d] }}
                            </label>
                        @endforeach
                    </div>
                    @if ($errors->has('workingDays'))<p class="mt-2 text-sm text-danger">{{ $errors->first('workingDays') }}</p>@endif
                    <p class="mt-3 text-xs text-muted">Para cerrar fechas puntuales (vacaciones, viajes) usa «Bloquear día» en el calendario.</p>
                </fieldset>
            </x-panel.card>
            <div class="flex flex-wrap gap-3">
                <button type="submit" class="{{ Ui::panelButton() }}"><x-lucide-save class="size-4" aria-hidden="true" /> Guardar disponibilidad</button>
                <a href="{{ route('panel.calendar') }}" class="{{ Ui::panelButton('outline') }}">Volver al calendario</a>
            </div>
        </form>

        <x-panel.card title="Próximos días bloqueados" class="xl:self-start">
            @if ($blocks->isEmpty())
                <p class="text-sm text-muted">No hay días bloqueados. Bloquéalos desde el calendario.</p>
            @else
                <ul class="space-y-2">
                    @foreach ($blocks as $b)
                        @php $date = substr((string) $b->date, 0, 10); @endphp
                        <li><a href="{{ route('panel.calendar', ['mes' => substr($date, 0, 7), 'dia' => $date]) }}" class="flex items-start gap-2 rounded-xl border border-border p-3 text-sm hover:border-primary/60">
                            <x-lucide-lock class="mt-0.5 size-4 shrink-0 text-danger" aria-hidden="true" />
                            <span class="min-w-0"><span class="block">{{ \App\Domain\CalendarDate::formatTitle($date) }}</span>
                                @if ($b->reason)<span class="block truncate text-xs text-muted">{{ $b->reason }}</span>@endif</span>
                        </a></li>
                    @endforeach
                </ul>
            @endif
        </x-panel.card>
    </div>
@endsection
