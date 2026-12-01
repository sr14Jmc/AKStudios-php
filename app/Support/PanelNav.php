<?php

/**
 * Menú del panel agrupado por tipo de tarea (SPEC cap. 22.2 y 36).
 * Solo aparecen las secciones cuya ruta ya existe: así el menú crece solo a
 * medida que se agregan las etapas. Los grupos `adminOnly` los ven solo los
 * administradores.
 *
 * Traslado de NAV de `AdminShell.tsx`.
 */

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Route;

final class PanelNav
{
    /** Grupos del menú: [título, solo administradores, [[ruta, texto, ícono lucide]]]. */
    private const GROUPS = [
        ['Operación', false, [
            ['panel.home', 'Resumen', 'layout-dashboard'],
            ['panel.reminders', 'Recordatorios', 'bell-ring'],
            ['panel.quotes', 'Cotizaciones', 'file-text'],
            ['panel.reservations', 'Reservas', 'calendar-check'],
            ['panel.clients', 'Clientes', 'users'],
            ['panel.galleries', 'Galerías', 'aperture'],
            ['panel.calendar', 'Calendario', 'calendar-days'],
        ]],
        ['Negocio', true, [
            ['panel.reports', 'Reportes', 'chart-column'],
        ]],
        ['Catálogo', false, [
            ['panel.categories', 'Servicios', 'layers'],
            ['panel.packages', 'Paquetes', 'package'],
            ['panel.extras', 'Extras', 'circle-plus'],
            ['panel.promotions', 'Promociones', 'megaphone'],
            ['panel.vouchers', 'Vales', 'ticket'],
        ]],
        ['Contenido', false, [
            ['panel.pages', 'Textos de la web', 'type'],
            ['panel.portfolio', 'Portafolio', 'layout-grid'],
            ['panel.news', 'Actualidad', 'newspaper'],
            ['panel.testimonials', 'Testimonios', 'message-square-quote'],
            ['panel.media', 'Fotos', 'images'],
            ['panel.site', 'Datos y redes', 'contact'],
        ]],
        ['Ajustes', true, [
            ['panel.team', 'Equipo', 'users-round'],
            ['panel.contract', 'Contrato', 'file-signature'],
        ]],
    ];

    /**
     * Grupos visibles para la persona, con la marca de la sección actual y
     * un contador opcional por ruta (p. ej. recordatorios pendientes).
     *
     * @param  array<string, int>  $badges
     * @return list<array{title: string, items: list<array{url: string, label: string, icon: string, active: bool, badge: int}>}>
     */
    public static function for(User $user, array $badges = []): array
    {
        $groups = [];
        foreach (self::GROUPS as [$title, $adminOnly, $items]) {
            if ($adminOnly && ! $user->isAdmin()) {
                continue;
            }
            $visible = [];
            foreach ($items as [$route, $label, $icon]) {
                if (! Route::has($route)) {
                    continue;
                }
                // La sección queda marcada también en sus pantallas internas (panel.quotes.show…).
                $active = $route === 'panel.home' ? request()->routeIs('panel.home') : request()->routeIs($route, $route.'.*');
                $visible[] = ['url' => route($route), 'label' => $label, 'icon' => $icon, 'active' => $active, 'badge' => $badges[$route] ?? 0];
            }
            if ($visible) {
                $groups[] = ['title' => $title, 'items' => $visible];
            }
        }

        return $groups;
    }
}
