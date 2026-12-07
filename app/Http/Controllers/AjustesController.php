<?php

namespace App\Http\Controllers;

use App\Support\DeviceTheme;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Cookie;

class AjustesController extends Controller
{
    public function index(Request $request, DeviceTheme $theme): View
    {
        return view('ajustes.index', [
            'appearance' => $theme->resolve($request),
            'soloConImagen' => (bool) DB::table('ajustes_catalogo')->where('id', 1)->value('solo_con_imagen'),
        ]);
    }

    public function updateCatalogo(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'solo_con_imagen' => ['required', Rule::in(['0', '1'])],
        ]);

        DB::table('ajustes_catalogo')->updateOrInsert(
            ['id' => 1],
            ['solo_con_imagen' => $data['solo_con_imagen'] === '1']
        );

        return redirect()->route('ajustes.index')->with('success', 'Configuración del catálogo público guardada.');
    }

    public function update(Request $request): RedirectResponse
    {
        $preferences = $request->validate([
            'theme' => ['required', 'string', Rule::in(array_keys(config('theme.styles')))],
            'color' => ['required', 'string', Rule::in(array_keys(config('theme.colors')))],
        ], attributes: ['theme' => 'tema', 'color' => 'color']);

        // A persistent, encrypted cookie belongs to this browser, not the account.
        $cookie = Cookie::create(DeviceTheme::COOKIE)
            ->withValue(json_encode($preferences, JSON_THROW_ON_ERROR))
            ->withExpires(now()->addYear())
            ->withSecure($request->isSecure())
            ->withHttpOnly(true)
            ->withSameSite(Cookie::SAMESITE_LAX);

        return redirect()->route('ajustes.index')
            ->withCookie($cookie)
            ->with('success', 'Tema y color guardados en este dispositivo.');
    }
}
