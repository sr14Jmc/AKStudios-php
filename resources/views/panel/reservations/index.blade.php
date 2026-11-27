{{-- Reservas: solicitudes de fecha (no están confirmadas hasta que el equipo las confirme). Traslado de ReservationsView.tsx. --}}
@extends('layouts.panel', ['title' => 'Reservas'])

@section('content')
    <x-panel.page-title title="Reservas" description="Solicitudes de fecha. Una solicitud no está confirmada hasta que tú la confirmes." />
    <x-panel.status-filter :url="route('panel.reservations')" :statuses="array_keys(\App\Domain\RequestStatus::RESERVATION_LABELS)" :current="$status" />
    <x-panel.request-list empty="No hay reservas con este filtro" :rows="$reservations->map(fn ($r) => [
        'url' => route('panel.reservations.show', $r),
        'code' => $r->code,
        'status' => $r->status,
        'clientName' => $r->client_name,
        'subject' => collect([$r->service_name, $r->package_name])->filter()->join(' · ') ?: $r->service_id,
        'eventDate' => $r->event_date,
        'amount' => null,
        'createdAt' => $r->created_at,
    ])->all()" />
@endsection
