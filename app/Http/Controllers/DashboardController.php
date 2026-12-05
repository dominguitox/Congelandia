<?php

namespace App\Http\Controllers;

use App\Models\ListaPrecio;
use App\Models\Salida;
use App\Models\Proveedor;
use App\Models\Categoria;
use App\Models\Promocion;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Exception;
use Carbon\Carbon;

use App\Models\Producto;

class DashboardController extends Controller
{
    public function index()
    {
        try {
            $corte = now()->startOfSecond();
            $salidasRecientes = Salida::ventas()->with(['detalles', 'usuario'])
                ->orderByDesc('fecha')
                ->orderByDesc('idSalida')
                ->paginate(10, ['*'], 'pagina_ventas')
                ->withQueryString()
                ->fragment('ventas-recientes');


            // 1. Cálculos exclusivos para HOY
            $salidasHoy = Salida::ventasHasta($corte)->with('detalles')->get();

            $totalVentasHoy = $salidasHoy->sum('totalSalida');
            $ordenesHoy = $salidasHoy->count();

            $promocionesActivas = Promocion::vigentes()
                ->with('producto')
                ->orderBy('porcentajeDescuento', 'desc')
                ->get();
            $cantidadPromocionesActivas = $promocionesActivas->count();

            // Sumar la cantidad de todos los detalles de las ventas de hoy
            $productosVendidosHoy = $salidasHoy->sum(function ($salida) {
                return $salida->detalles->sum('cantidad');
            });

            $productos = Producto::conDetalle()->get();
            $alertasActivas = 0;
            $listaAlertas = [];

            foreach ($productos as $producto) {
                $stockBajo = $producto->stock < 10;

                if ($stockBajo) {
                    $listaAlertas[] = ($producto);
                    $alertasActivas++;
                }
            }
            //dd($listaAlertas);

            // Descomentar para debug
            // dd($productos);
            // dd($salidasHoy);

            $proveedores = Proveedor::whereNull('deleted_at')->get();
            $categorias = Categoria::whereNull('deleted_at')->get();

            return view('dashboard.index', compact(
                'salidasHoy',
                'salidasRecientes',
                'totalVentasHoy',
                'proveedores',
                'categorias',
                'productos',
                'alertasActivas',
                'ordenesHoy',
                'productosVendidosHoy',
                'listaAlertas',
                'promocionesActivas',
                'cantidadPromocionesActivas',
                'corte',
            ));
        } catch (Exception $e) {
            report($e);
            abort(500, 'Error al cargar el dashboard.');
        }


    }

    public function ventas(Request $request)
    {
        $datos = $request->validate(['corte' => ['required', 'date_format:Y-m-d H:i:s']]);
        $corte = Carbon::createFromFormat('Y-m-d H:i:s', $datos['corte'], config('app.timezone'));
        abort_if($corte->greaterThan(now()->endOfSecond()), 404);

        $consulta = Salida::ventasHasta($corte);
        $total = (clone $consulta)->sum('totalSalida');
        $ventas = $consulta->with(['detalles', 'usuario'])
            ->orderByDesc('fecha')->orderByDesc('idSalida')
            ->paginate(50)->withQueryString();

        return view('dashboard.ventas', compact('ventas', 'total', 'corte'));
    }
}
