<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use Illuminate\Http\Request;

/**
 * Admin → Wi-Fi (module "wifi"): the network name and password shown on the tap page
 * (restaurants.links.wifi). Its own screen, like every module, so Contenido keeps only the page-wide settings.
 */
class WifiController extends Controller
{
    public function index(Restaurant $restaurant)
    {
        return view('admin.wifi', [
            'restaurant' => $restaurant,
            'wifi' => (array) ($restaurant->links['wifi'] ?? []),
            'shown' => in_array('wifi', (array) $restaurant->enabled_blocks, true),
        ]);
    }

    public function update(Request $request, Restaurant $restaurant)
    {
        $data = $request->validate([
            'wifi_enabled' => ['nullable', 'boolean'],
            'wifi_ssid' => ['nullable', 'string', 'max:64', 'required_if:wifi_enabled,1'],
            'wifi_password' => ['nullable', 'string', 'max:64'],
        ], ['wifi_ssid.required_if' => 'Escriba el nombre de la red Wi-Fi o desactive el bloque.']);

        $enabled = $request->boolean('wifi_enabled');
        $links = (array) $restaurant->links;
        $links['wifi'] = [
            'enabled' => $enabled,
            'ssid' => trim((string) ($data['wifi_ssid'] ?? '')) ?: null,
            'password' => (string) ($data['wifi_password'] ?? '') ?: null,
        ];
        $restaurant->links = $links;

        // Turning it on here also puts the block on the page (at the end); turning it off leaves the order alone.
        $blocks = (array) $restaurant->enabled_blocks;
        if ($enabled && $blocks !== [] && ! in_array('wifi', $blocks, true)) {
            $restaurant->enabled_blocks = [...$blocks, 'wifi'];
        }
        $restaurant->save();

        return back()->with('status', 'Wi-Fi: guardado.');
    }
}
