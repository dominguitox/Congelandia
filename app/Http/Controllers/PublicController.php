<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Promocion;
use App\Models\Version;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PublicController extends Controller
{
    private ?array $codigosConImagen = null;

    public function index()
    {
        $version = Version::actual();

        $productos = $this->productosPublicos()
            ->orderByDesc('descuento_vigente')
            ->orderBy('nombre')
            ->limit(6)
            ->get();

        $categorias = $this->categoriasConProductos();

        return view('public.index', compact(
            'productos',
            'categorias',
            'version'
        ));
    }

    public function catalogo(Request $request)
    {
        $version = Version::actual();
        $categorias = $this->categoriasConProductos();
        $totalProductos = $categorias->sum('productos_count');

        $busqueda = trim((string) $request->query('q', ''));
        $categoriaId = $request->query('categoria');
        $orden = (string) $request->query('orden', 'nombre');

        $productos = $this->productosPublicos()
            ->when($busqueda !== '', function ($query) use ($busqueda) {
                $query->where(function ($query) use ($busqueda) {
                    $query->where('nombre', 'like', '%' . $busqueda . '%')
                        ->orWhere('descripcion', 'like', '%' . $busqueda . '%');
                });
            })
            ->when($categoriaId, fn ($query) => $query->where('idCategoria', $categoriaId))
            ->get();

        $productos = match ($orden) {
            'ofertas' => $productos->sortByDesc(fn ($producto) => $producto->descuento_vigente ?? 0),
            'precio-asc' => $productos->sortBy(fn ($producto) => $producto->precioPublico() ?? PHP_INT_MAX),
            'precio-desc' => $productos->sortByDesc(fn ($producto) => $producto->precioPublico() ?? -1),
            default => $productos->sortBy('nombre'),
        };

        $productos = $productos->values();

        $categoriaActiva = $categorias->firstWhere('idCategoria', (int) $categoriaId);
        return view('public.catalogo', compact(
            'productos',
            'categorias',
            'categoriaActiva',
            'busqueda',
            'orden',
            'totalProductos',
            'version'
        ));
    }

    public function contacto()
    {
        $version = Version::actual();

        return view('public.contacto', compact('version'));
    }

    private function productosPublicos(): Builder
    {
        $query = Producto::with(['imagenes', 'precioActual', 'categoria'])->addSelect([
            'descuento_vigente' => Promocion::vigentes()
                ->select('porcentajeDescuento')
                ->whereColumn('codigoProducto', 'producto.codigo')
                ->latest('fechaInicio')
                ->limit(1),
        ]);

        if ($this->soloConImagen()) {
            $query->whereIn('codigo', $this->codigosConImagen());
        }

        return $query;
    }

    private function soloConImagen(): bool
    {
        return (bool) DB::table('ajustes_catalogo')->where('id', 1)->value('solo_con_imagen');
    }

    private function codigosConImagen(): array
    {
        return $this->codigosConImagen ??= Producto::whereHas('imagenes')->with('imagenes')->get()
            ->filter(function ($producto) {
                $ruta = $producto->imagenes->first()?->rutaImagen;

                return $ruta && is_file(public_path($ruta));
            })->pluck('codigo')->all();
    }

    /**
     * Categorias visibles en el sitio publico: solo las que
     * tienen productos y sin la categoria tecnica "Sin Categoria".
     */
    private function categoriasConProductos()
    {
        return Categoria::withCount(['productos' => function ($query) {
            if ($this->soloConImagen()) {
                $query->whereIn('codigo', $this->codigosConImagen());
            }
        }])
            ->orderBy('nombre')
            ->get()
            ->filter(fn ($categoria) => $categoria->productos_count > 0)
            ->reject(fn ($categoria) => Str::slug($categoria->nombre) === 'sin-categoria')
            ->values();
    }

    public function versionInfo()
    {
        $version = Version::actual();

        if (!$version) {
            return response('No hay datos de versión.', 200)->header('Content-Type', 'text/plain');
        }

        $fechaCreacion = Carbon::parse($version->fecha_creacion);
        $hoy = Carbon::now();

        $diasDiferencia = (int) $fechaCreacion->diffInDays($hoy);

        $texto = "APLICACIÓN: Congelandia\n";
        $texto .= "DESARROLLADORES: Domingo Herrera y Elías Pérez\n";
        $texto .= "VERSION: " . $version->numero . "\n";
        if ($version->commit) {
            $texto .= "COMMIT: " . $version->commit . "\n";
        }
        $texto .= "FECHA: " . ($version->fecha_creacion ?? 'No registrada') . " (" . $diasDiferencia . " días)\n";
        $texto .= "DETALLES: \n" . $version->comentarios . "\n";

        return response($texto, 200)->header('Content-Type', 'text/plain');
    }
}
