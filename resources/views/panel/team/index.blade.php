{{--
    Equipo (solo administradores): cuentas que entran al panel.
    Arriba "Agregar persona" (cuenta aprobada con contraseña temporal); luego
    las solicitudes pendientes y las demás cuentas con sus botones.
    Traslado de TeamView.tsx, AddMemberForm.tsx, MemberActions.tsx y AccessDetails.tsx.
--}}
@extends('layouts.panel', ['title' => 'Equipo'])

@section('content')
    @php
        $access = session('access');
        $pending = $members->filter(fn ($m) => $m->status() === 'pendiente')->count();
        $statusPill = [
            'pendiente' => ['Pendiente', 'border-warning/50 bg-warning/10 text-warning'],
            'activa' => ['Activa', 'border-success/50 bg-success/10 text-success'],
            'desactivada' => ['Desactivada', 'border-border bg-elevated text-muted'],
        ];
        $pill = 'rounded-full border px-2.5 py-0.5 text-xs font-medium';
        $small = 'px-3 py-1.5 text-sm';
        $input = \App\Support\Ui::PANEL_INPUT;
        $openForm = $errors->any() || old('email');
    @endphp

    <x-panel.page-title title="Equipo"
        description="Quién puede entrar al panel. Agrega a alguien tú mismo, o aprueba a quien pidió acceso desde la pantalla de ingreso." />

    {{-- Agregar persona --}}
    <div class="mb-6 flex" x-data="{
            open: @js((bool) $openForm),
            password: @js(old('password', $suggested)),
            /** Contraseña temporal al azar (misma regla que el servidor). */
            generate() {
                const abc = 'abcdefghjkmnpqrstuvwxyz23456789';
                const bytes = crypto.getRandomValues(new Uint32Array(12));
                const chars = [...bytes].map((b) => abc[b % abc.length]).join('');
                this.password = [0, 4, 8].map((i) => chars.slice(i, i + 4)).join('-');
            },
        }">
        @if ($access && $access['created'])
            <section class="w-full rounded-2xl border border-success/40 bg-success/5 p-5" aria-live="polite" x-show="!open">
                <h2 class="font-semibold">Cuenta creada para {{ $access['name'] }}</h2>
                <p class="mt-1 text-sm text-muted">Pásale estos datos. La contraseña temporal solo se muestra ahora; al entrar, el panel le pedirá crear la suya.</p>
                @include('panel.team.access-details', ['access' => $access])
                <div class="mt-4 flex flex-wrap gap-2">
                    <button type="button" @click="generate(); open = true" class="{{ \App\Support\Ui::panelButton('outline') }}">
                        <x-lucide-user-plus class="size-4" aria-hidden="true" /> Agregar otra persona
                    </button>
                    <a href="{{ route('panel.team') }}" class="{{ \App\Support\Ui::panelButton('ghost') }}">Listo</a>
                </div>
            </section>
        @else
            <button type="button" x-show="!open" @click="generate(); open = true" class="{{ \App\Support\Ui::panelButton() }}">
                <x-lucide-user-plus class="size-4" aria-hidden="true" /> Agregar persona
            </button>
        @endif

        <form x-cloak x-show="open" method="POST" action="{{ route('panel.team.store') }}" novalidate class="w-full space-y-4 rounded-2xl border border-border bg-surface p-5">
            @csrf
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="font-semibold">Agregar persona</h2>
                    <p class="mt-0.5 text-xs text-muted">Entra aprobada y con el rol que elijas. No necesita pedir acceso.</p>
                </div>
                <button type="button" @click="open = false" class="{{ \App\Support\Ui::panelButton('ghost', 'px-2 py-1.5') }}" aria-label="Cerrar">
                    <x-lucide-x class="size-4" aria-hidden="true" />
                </button>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-panel.field label="Nombre" name="name" autocomplete="off" />
                <x-panel.field label="Correo con el que entrará" name="email" type="email" autocomplete="off" />
            </div>
            <fieldset>
                <legend class="mb-2 text-sm font-medium">Rol</legend>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach (['staff', 'admin'] as $role)
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-border p-3 has-[:checked]:border-primary has-[:checked]:bg-primary/10">
                            <input type="radio" name="role" value="{{ $role }}" @checked(old('role', 'staff') === $role) class="mt-1 accent-[var(--ak-primary)]">
                            <span>
                                <span class="block text-sm font-medium">{{ $roles[$role]['label'] }}</span>
                                <span class="block text-xs text-muted">{{ $roles[$role]['description'] }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <x-panel.field label="Contraseña temporal" name="password" :hint="'Se generó al azar. Puedes cambiarla; mínimo '.config('ak.min_password').' caracteres.'">
                <div class="flex gap-2">
                    <input id="field-password" name="password" x-model="password" autocomplete="off" spellcheck="false" class="{{ $input }} font-mono"
                        @error('password') aria-invalid="true" @enderror>
                    <button type="button" @click="generate()" class="{{ \App\Support\Ui::panelButton('outline', 'shrink-0 px-3') }}" title="Generar otra">
                        <x-lucide-refresh-cw class="size-4" aria-hidden="true" /><span class="sr-only">Generar otra</span>
                    </button>
                </div>
            </x-panel.field>
            <button type="submit" class="{{ \App\Support\Ui::panelButton() }}">
                <x-lucide-user-plus class="size-4" aria-hidden="true" /> Crear cuenta
            </button>
        </form>
    </div>

    @if ($pending > 0)
        <p class="mb-6 rounded-xl border border-warning/40 bg-warning/10 p-3 text-sm" role="status">
            {{ $pending === 1 ? 'Hay 1 solicitud de acceso por revisar.' : "Hay {$pending} solicitudes de acceso por revisar." }}
        </p>
    @endif

    <ul class="divide-y divide-border rounded-2xl border border-border bg-surface">
        @foreach ($members as $m)
            @php
                $status = $m->status();
                $owner = \App\Services\TeamService::isOwner($m);
                $isSelf = $m->is($self);
            @endphp
            <li class="flex flex-col gap-3 p-4 sm:p-5 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex min-w-0 items-start gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-full bg-elevated text-primary">
                        <x-lucide-users class="size-5" aria-hidden="true" />
                    </span>
                    <div class="min-w-0">
                        <p class="truncate font-medium">{{ $m->name }} @if ($isSelf)<span class="text-sm text-muted">(tú)</span>@endif</p>
                        <p class="truncate text-sm text-muted">{{ $m->email }}</p>
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            <span class="{{ $pill }} {{ $statusPill[$status][1] }}">{{ $statusPill[$status][0] }}</span>
                            <span class="{{ $pill }} border-border text-text/80">{{ $roles[$m->role]['label'] }}</span>
                            @if ($owner)<span class="{{ $pill }} border-primary/50 bg-primary/10 text-primary">Titular</span>@endif
                            @if ($m->must_change_password && $status === 'activa')
                                <span class="{{ $pill }} border-border bg-elevated text-muted">Aún no crea su contraseña</span>
                            @endif
                            <span class="text-xs text-muted">{{ $status === 'pendiente' ? 'Pidió acceso el' : 'Desde el' }} {{ \App\Support\Ui::dateTime($m->created_at, false) }}</span>
                        </div>
                    </div>
                </div>

                @if (! $isSelf && ! $owner)
                    @php
                        // Formulario de una sola acción (rol y estado).
                        $update = fn (string $role, bool $active, string $variant, string $icon, string $label) =>
                            '<form method="POST" action="'.route('panel.team.update', $m).'">'.csrf_field().method_field('PUT')
                            .'<input type="hidden" name="role" value="'.$role.'"><input type="hidden" name="active" value="'.($active ? 1 : 0).'">'
                            .'<button type="submit" class="'.\App\Support\Ui::panelButton($variant, $small).'">'.svg('lucide-'.$icon, 'size-4', ['aria-hidden' => 'true'])->toHtml().' '.e($label).'</button></form>';
                        $showAccess = $access && ! $access['created'] && $access['id'] === $m->id;
                    @endphp
                    <div class="flex flex-wrap items-center gap-2" x-data="{ confirm: false }">
                        @if ($status === 'pendiente')
                            <template x-if="!confirm">
                                <div class="flex flex-wrap items-center gap-2">
                                    {!! $update('staff', true, 'primary', 'check', 'Aprobar') !!}
                                    {!! $update('admin', true, 'outline', 'shield-check', 'Aprobar como administrador') !!}
                                    <button type="button" @click="confirm = true" class="{{ \App\Support\Ui::panelButton('ghost', $small) }}">
                                        <x-lucide-x class="size-4" aria-hidden="true" /> Rechazar
                                    </button>
                                </div>
                            </template>
                            <template x-if="confirm">
                                <form method="POST" action="{{ route('panel.team.destroy', $m) }}" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    @method('DELETE')
                                    <span class="text-sm">¿Rechazar esta solicitud?</span>
                                    <button type="submit" class="{{ \App\Support\Ui::panelButton('danger', $small) }}">Sí, rechazar</button>
                                    <button type="button" @click="confirm = false" class="{{ \App\Support\Ui::panelButton('ghost', $small) }}">Cancelar</button>
                                </form>
                            </template>
                        @elseif ($status === 'activa' && $showAccess)
                            <div class="w-full lg:w-96">
                                <p class="text-sm font-medium">Nueva contraseña temporal para {{ $m->name }}</p>
                                @include('panel.team.access-details', ['access' => $access])
                                <a href="{{ route('panel.team') }}" class="{{ \App\Support\Ui::panelButton('ghost', $small.' mt-2') }}">Listo</a>
                            </div>
                        @elseif ($status === 'activa')
                            <template x-if="!confirm">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($m->role === 'admin')
                                        {!! $update('staff', true, 'outline', 'shield-off', 'Quitar administrador') !!}
                                    @else
                                        {!! $update('admin', true, 'outline', 'shield-check', 'Hacer administrador') !!}
                                    @endif
                                    <button type="button" @click="confirm = true" class="{{ \App\Support\Ui::panelButton('outline', $small) }}">
                                        <x-lucide-key-round class="size-4" aria-hidden="true" /> Nueva contraseña temporal
                                    </button>
                                    {!! $update($m->role, false, 'danger', 'user-x', 'Desactivar') !!}
                                </div>
                            </template>
                            <template x-if="confirm">
                                <form method="POST" action="{{ route('panel.team.password', $m) }}" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    <span class="text-sm">¿Darle una contraseña temporal? Se cerrarán sus sesiones.</span>
                                    <button type="submit" class="{{ \App\Support\Ui::panelButton('primary', $small) }}">Sí, dar contraseña</button>
                                    <button type="button" @click="confirm = false" class="{{ \App\Support\Ui::panelButton('ghost', $small) }}">Cancelar</button>
                                </form>
                            </template>
                        @else
                            {!! $update($m->role, true, 'outline', 'user-check', 'Reactivar') !!}
                        @endif
                    </div>
                @endif
            </li>
        @endforeach
    </ul>

    <dl class="mt-4 grid gap-2 text-sm text-muted sm:grid-cols-2">
        @foreach (['admin', 'staff'] as $role)
            <div>
                <dt class="inline font-semibold text-text">{{ $roles[$role]['label'] }}: </dt>
                <dd class="inline">{{ $roles[$role]['description'] }}</dd>
            </div>
        @endforeach
    </dl>
@endsection
