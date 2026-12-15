<?php

namespace App\Support;

use App\Models\Restaurant;

/**
 * The parts of TapFlower a restaurant can have. Marketing Sunflower grants them per restaurant
 * (/admin/modulos, super-admin); restaurants.modules holds the granted keys.
 *
 *  - Page modules are blocks of the diner tap page. The owner turns granted ones on/off and orders
 *    them in Admin → Contenido (restaurants.enabled_blocks); a block that isn't granted never shows.
 *  - Other modules are admin features: weekly reports, and waiters (cards held by each waiter, with
 *    per-waiter stats). Without waiters, a restaurant's cards belong to a branch only.
 *
 * Each module names the admin screen where its entries are edited, if it has one. Adding a module:
 * a key here, its block in TapPage/tap.page (page modules), its screen and routes behind
 * `module:{key}`.
 */
final class Modules
{
    /** key => [label, description, page block?, admin route of its editor or null] */
    public const ALL = [
        'menu' => ['Menú', 'Menú en la página (platillos editables) o enlace a un menú externo.', true, 'admin.menu'],
        'events' => ['Eventos', 'Eventos con fecha (p. ej. chef invitado): el próximo y los anteriores.', true, 'admin.events'],
        'survey' => ['Encuesta', 'Preguntas al comensal y su reparto.', true, 'admin.survey'],
        'reviews' => ['Reseñas', 'Enlaces de reseñas y «Avisar al gerente».', true, 'admin.branches'],
        'branches' => ['Sucursales', 'Direcciones, teléfonos y cómo llegar.', true, 'admin.branches'],
        'wifi' => ['Wi-Fi', 'Red y contraseña del Wi-Fi.', true, 'admin.wifi'],
        'waiters' => ['Meseros', 'Cada tarjeta de un mesero: visitas, encuestas y reseñas por mesero. Sin este módulo, las tarjetas son de la sucursal.', false, 'admin.team'],
        'reports' => ['Reportes semanales', 'Reporte de cada semana por mesero y sucursal, por correo y en el admin.', false, 'admin.reports'],
    ];

    /** Page blocks in their default order. Same list as TapPage::BLOCKS. */
    public static function pageKeys(): array
    {
        return array_keys(array_filter(self::ALL, fn ($m) => $m[2]));
    }

    public static function keys(): array
    {
        return array_keys(self::ALL);
    }

    public static function label(string $key): string
    {
        return self::ALL[$key][0] ?? $key;
    }

    /**
     * The restaurant's granted modules. A restaurant saved before modules existed (modules null)
     * has every page module and no reports.
     */
    public static function granted(Restaurant $restaurant): array
    {
        $modules = $restaurant->modules;
        if (! is_array($modules)) {
            return self::pageKeys();
        }

        return array_values(array_intersect(self::keys(), $modules));
    }

    public static function has(Restaurant $restaurant, string $key): bool
    {
        return in_array($key, self::granted($restaurant), true);
    }

    /** Default for a new restaurant: every page module, no paid features. */
    public static function starter(): array
    {
        return self::pageKeys();
    }
}
