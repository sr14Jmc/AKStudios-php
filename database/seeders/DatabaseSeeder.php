<?php

/**
 * Carga inicial de la base. Es seguro correrla en cada despliegue: no pisa
 * lo que el estudio cambió desde el panel.
 * - Catálogo (servicios, paquetes, extras): una sola vez y solo si no hay
 *   servicios (así, si el estudio elimina servicios, no vuelven solos).
 * - Promociones y portafolio iniciales: una sola vez (queda una marca en
 *   studio_settings; si luego se borran, no vuelven).
 * - Usuario de prueba: solo en la PC (APP_ENV=local) y si no hay usuarios.
 *
 * Los datos salen de `database/data/*.json`, exportados de la versión React.
 */

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Extra;
use App\Models\Package;
use App\Models\PortfolioItem;
use App\Models\Promotion;
use App\Models\StudioSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /** Cuenta de prueba para la PC (nunca en el hosting). */
    public const DEV_ADMIN = ['email' => 'admin@akstudios.local', 'name' => 'Administrador AK', 'password' => 'ak-admin-2026'];

    /** Trabajos que la web mostraba antes del panel (fotos reales del estudio, con autorización). */
    private const PORTFOLIO = [
        ['p1.webp', 'Abuela y nieta entre nubes', 'Infantil', 'wide'],
        ['p2.webp', 'Aniversario de academia de danza', 'Eventos', 'tall'],
        ['p3.webp', 'Maternidad en pareja', 'Estudio', 'square'],
        ['p4.webp', 'Dúo de clowns', 'Marca personal', 'square'],
        ['p5.webp', 'Concurso de marinera', 'Eventos', 'tall'],
        ['p6.webp', 'Pre boda en el bosque', 'Bodas', 'tall'],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $this->once('seed:catalog-v1', fn () => $this->seedCatalog());
            $this->once('seed:content-v1', fn () => $this->seedPromotions());
            $this->once('seed:portfolio-v1', fn () => $this->seedPortfolio());
            $this->seedDevAdmin();
        });
    }

    /** Lee un archivo de `database/data`. */
    private function data(string $file): array
    {
        return json_decode(file_get_contents(database_path("data/{$file}")), true, flags: JSON_THROW_ON_ERROR);
    }

    /** Ejecuta `$fn` solo la primera vez y deja la marca. */
    private function once(string $flag, callable $fn): void
    {
        if (StudioSetting::query()->whereKey($flag)->exists()) {
            return;
        }
        $fn();
        StudioSetting::query()->create(['key' => $flag, 'value' => ['at' => now()->toIso8601String()]]);
    }

    private function seedCatalog(): void
    {
        if (Category::query()->exists()) {
            return;
        }
        $catalog = $this->data('catalog.json');
        foreach ($catalog['categories'] as $c) {
            Category::query()->create([
                'id' => $c['id'], 'name' => $c['name'], 'summary' => $c['summary'], 'tone' => $c['tone'],
                'image' => $c['image'], 'sort_order' => $c['sortOrder'], 'active' => $c['active'],
            ]);
        }
        foreach ($catalog['packages'] as $p) {
            Package::query()->create([
                'id' => $p['id'], 'category_id' => $p['categoryId'], 'name' => $p['name'],
                'price_cents' => $p['priceCents'], 'regular_price_cents' => $p['regularPriceCents'], 'currency' => $p['currency'],
                'duration' => $p['duration'], 'delivery' => $p['delivery'], 'deliverables' => $p['deliverables'],
                'deposit_percent' => $p['depositPercent'], 'badge' => $p['badge'], 'image' => $p['image'],
                'active' => $p['active'], 'sort_order' => $p['sortOrder'],
            ]);
        }
        foreach ($catalog['extras'] as $e) {
            Extra::query()->create([
                'id' => $e['id'], 'name' => $e['name'], 'unit_price_cents' => $e['unitPriceCents'], 'unit' => $e['unit'],
                'allows_quantity' => $e['allowsQuantity'], 'active' => $e['active'], 'sort_order' => $e['sortOrder'],
            ]);
        }
    }

    private function seedPromotions(): void
    {
        foreach ($this->data('promotions.json') as $p) {
            Promotion::query()->create([
                'title' => $p['title'], 'description' => $p['description'], 'status' => $p['status'],
                'starts_on' => $p['startsOn'], 'ends_on' => $p['endsOn'], 'dates_confirmed' => $p['datesConfirmed'],
                'price_cents' => $p['priceCents'], 'regular_price_cents' => $p['regularPriceCents'],
                'cta_label' => $p['ctaLabel'], 'cta_href' => $p['ctaHref'], 'image' => $p['image'], 'sort_order' => $p['sortOrder'],
            ]);
        }
    }

    private function seedPortfolio(): void
    {
        foreach (self::PORTFOLIO as $i => [$file, $title, $category, $shape]) {
            PortfolioItem::query()->create([
                'title' => $title, 'category' => $category, 'shape' => $shape,
                'image' => "/images/portafolio/{$file}", 'on_home' => true, 'active' => true, 'sort_order' => $i + 1,
            ]);
        }
    }

    private function seedDevAdmin(): void
    {
        if (! app()->environment('local', 'testing') || User::query()->exists()) {
            return;
        }
        User::query()->create(self::DEV_ADMIN + ['role' => 'admin', 'active' => true, 'approved_at' => now()]);
    }
}
