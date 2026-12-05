<?php

namespace App\Services;

use Illuminate\Support\Collection;

class ValorInventario
{
    public static function calcular(Collection $productos): array
    {
        $incluidos = $productos->filter(fn ($p) => is_numeric($p->stock) && $p->stock >= 0
            && is_numeric($p->precio) && $p->precio >= 0)
            ->map(function ($p) {
                $centavos = (int) round((float) $p->precio * 100);

                return [
                    'nombre' => $p->nombre,
                    'codigo' => $p->codigo,
                    'stock' => (int) $p->stock,
                    'precio' => $centavos / 100,
                    'subtotalCentavos' => (int) $p->stock * $centavos,
                ];
            })->values();

        return [
            'productos' => $incluidos,
            'totalCentavos' => $incluidos->sum('subtotalCentavos'),
            'excluidos' => $productos->count() - $incluidos->count(),
        ];
    }
}
