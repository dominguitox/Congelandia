<?php

// El controlador de la tabla Producto.
// Tiene los metodos:
// Crear,

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\DetalleIngreso;
use App\Models\ImagenProducto;
use App\Models\Ingreso;
use App\Models\ListaPrecio;
use App\Models\Producto;
use App\Models\Promocion;
use App\Models\Proveedor;
use App\Support\CodigoBarrasInterno;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductoController extends Controller
{
    public function crearProducto(Request $request)
    {
        $datos = $request->validate([
            'codigo' => ['required', 'string', 'max:50', Rule::unique('producto', 'codigo')],
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string'],
            ...$this->reglasRelacion($request, 'idCategoria', 'nuevaCategoria', 'categoria'),
            'precioVenta' => 'required|numeric|min:0',
            ...($request->integer('stockInicial') > 0
                ? $this->reglasRelacion($request, 'idProveedor', 'nuevoProveedor', 'proveedor')
                : ['idProveedor' => ['exclude'], 'nuevoProveedor' => ['exclude']]),
            'stockInicial' => 'nullable|integer|min:0',
            'precioCompra' => [Rule::requiredIf(fn () => $request->integer('stockInicial') > 0), 'nullable', 'numeric', 'min:0'],
            'imagen' => 'nullable|image|max:2048',
        ], [
            'codigo.required' => 'Ingresa un código de producto o genera uno interno.',
            'codigo.max' => 'El código no puede superar los 50 caracteres.',
            'codigo.unique' => 'Este código ya está registrado. Genera un código interno nuevo o ingresa otro distinto.',
        ]);

        try {
            DB::transaction(function () use ($request, $datos) {

                $idUsuario = auth()->user()->idUsuario;
                $producto = Producto::create([
                    'codigo' => $request->codigo,
                    'nombre' => $request->nombre,
                    'descripcion' => $request->descripcion,
                    'idCategoria' => $this->resolverRelacion(Categoria::class, $datos['idCategoria'] ?? null, $datos['nuevaCategoria'] ?? null),
                ]);

                ListaPrecio::create([
                    'codigoProducto' => $request->codigo,
                    'precioVenta' => $request->precioVenta,
                    'fechaInicio' => now(),
                ]);

                if ($request->integer('stockInicial') > 0) {
                    $totalCompra = $request->precioCompra * $request->stockInicial;
                    $ingreso = Ingreso::create([
                        'fecha' => now(),
                        'idProveedor' => $this->resolverRelacion(Proveedor::class, $datos['idProveedor'] ?? null, $datos['nuevoProveedor'] ?? null),
                        'idUsuario' => $idUsuario,
                        'totalCompra' => $totalCompra,
                    ]);

                    DetalleIngreso::create([
                        'idIngreso' => $ingreso->idIngreso,
                        'codigoProducto' => $request->codigo,
                        'cantidad' => $request->stockInicial,
                        'precioCompra' => $request->precioCompra,
                        'fechaVencimiento' => null,
                    ]);
                }
                if ($request->hasFile('imagen')) {
                    $archivo = $request->file('imagen');
                    $nombreArchivo = time().'_'.$archivo->getClientOriginalName();

                    $archivo->move(public_path('images/productos'), $nombreArchivo);
                    ImagenProducto::create([
                        'rutaImagen' => 'images/productos/'.$nombreArchivo,
                        'codigoProducto' => $producto->codigo,
                        'alt' => $request->nombre,
                        'descripcion' => 'Imagen de '.$request->nombre,
                    ]);
                }
            });

            return redirect()->back()->with('success', 'Producto creado e ingresado al stock correctamente.');

        } catch (QueryException $e) {
            // La validación unique puede quedar obsoleta si otra solicitud
            // registra el mismo código entre la validación y el INSERT.
            if ($this->esCodigoDuplicado($e)) {
                throw ValidationException::withMessages([
                    'codigo' => 'Este código ya está registrado. Genera un código interno nuevo o ingresa otro distinto.',
                ]);
            }

            return redirect()->back()->withInput()->with('error', 'Error al crear el producto: '.$e->getMessage());
        } catch (Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Error al crear el producto: '.$e->getMessage());
        }
    }

    public function generarCodigoInterno()
    {
        $fecha = now();
        $prefijo = CodigoBarrasInterno::prefijoFecha($fecha);

        // Solo se consideran códigos con el patrón interno de esa fecha. Se
        // incluyen los eliminados porque su código sigue ocupando la clave
        // primaria y no debe reutilizarse.
        $secuencia = (int) Producto::withTrashed()
            ->where('codigo', 'like', $prefijo.'%')
            ->pluck('codigo')
            ->map(fn ($codigo) => CodigoBarrasInterno::secuenciaDe((string) $codigo, $fecha) ?? 0)
            ->max();

        for ($intento = 0; $intento < 10; $intento++) {
            $secuencia++;

            if ($secuencia > CodigoBarrasInterno::MAX_SECUENCIA) {
                break;
            }

            $codigo = CodigoBarrasInterno::formatear($fecha, $secuencia);

            if (! Producto::withTrashed()->whereKey($codigo)->exists()) {
                return response()->json([
                    'codigo' => $codigo,
                    'formato' => CodigoBarrasInterno::FORMATO,
                    'mensaje' => 'Código interno del día '.$fecha->format('d-m-Y').' generado. Revísalo o edítalo antes de guardar.',
                ])->header('Cache-Control', 'no-store, private');
            }
        }

        return response()->json([
            'message' => 'Se agotó la secuencia diaria de códigos internos ('.CodigoBarrasInterno::MAX_SECUENCIA.'). Ingresa un código manualmente.',
        ], 503)->header('Cache-Control', 'no-store, private');
    }

    public function listarProductos(Request $request)
    {
        $pagina = filter_var($request->query('page', 1), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($pagina === false, 404, 'La página solicitada no existe.');
        $parametros = validator($request->query(), [
            'buscar' => ['nullable', 'string', 'max:100'],
            'orden' => ['nullable', 'in:alerta,nombre,categoria,proveedor,costo,precio,stock'],
            'direccion' => ['nullable', 'in:asc,desc'],
        ])->validate();
        $buscar = trim($parametros['buscar'] ?? '');
        $orden = $parametros['orden'] ?? 'nombre';
        $direccion = $parametros['direccion'] ?? 'asc';
        try {
            $productos = Producto::conDetalle()->orderBy('producto.nombre')->orderBy('producto.codigo')->get();
            // Descomentar para debug
            // dd($productos);
            $proveedores = Proveedor::whereNull('deleted_at')->get();
            $categorias = Categoria::whereNull('deleted_at')->get();
            $ofertasActivas = Promocion::vigentes()
                ->with('producto')
                ->orderBy('fechaFin')
                ->get();
            $ofertas = Promocion::with('producto')
                ->orderByDesc('fechaInicio')
                ->get();

        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Error: '.$e->getMessage());
        }

        $stockAlerta = $request->query('stock') === 'alerta';
        $termino = mb_strtolower($buscar);
        $productosFiltrados = $productos->filter(fn ($producto) => (! $stockAlerta || $producto->stock < 10)
            && ($termino === ''
            || str_contains(mb_strtolower($producto->nombre), $termino)
            || str_contains(mb_strtolower($producto->codigo), $termino)))
            ->sort(function ($a, $b) use ($orden, $direccion) {
                $valor = fn ($producto) => match ($orden) {
                    'alerta' => $producto->stock == 0 ? 0 : ($producto->stock < 10 ? 1 : 2),
                    'categoria' => mb_strtolower($producto->categoria ?? 'Sin categoría'),
                    'proveedor' => mb_strtolower($producto->proveedor ?? 'Sin proveedor'),
                    'costo' => (float) ($producto->costo ?? 0),
                    'precio' => (float) ($producto->precio ?? 0),
                    'stock' => (int) ($producto->stock ?? 0),
                    default => mb_strtolower($producto->nombre),
                };
                $valorA = $valor($a);
                $valorB = $valor($b);
                $comparacion = is_string($valorA) ? strcmp($valorA, $valorB) : ($valorA <=> $valorB);

                return ($direccion === 'desc' ? -$comparacion : $comparacion) ?: strcmp($a->codigo, $b->codigo);
            })->values();

        abort_if($pagina > max(1, (int) ceil($productosFiltrados->count() / 50)), 404, 'La página solicitada no existe.');
        // Los formularios y totales usan el catálogo completo; solo se pagina la tabla.
        $productosPagina = (new LengthAwarePaginator(
            $productosFiltrados->forPage($pagina, 50)->values(),
            $productosFiltrados->count(),
            50,
            $pagina,
            ['path' => $request->url()],
        ))->withQueryString();

        $valorInventario = \App\Services\ValorInventario::calcular($productos);

        return view('inventario.index', compact('productos', 'productosPagina', 'proveedores', 'categorias', 'ofertasActivas', 'ofertas', 'valorInventario', 'buscar', 'orden', 'direccion', 'stockAlerta'));
    }

    public function registrarIngreso(Request $request)
    {
        // Crear proveedores conserva el mismo permiso que el módulo administrativo.
        abort_if($request->input('idProveedor') === 'nuevo' && ! $request->user()->tieneRol('Administrador'), 404);

        $datos = $request->validate([
            'codigoProducto' => ['required', 'string', Rule::exists('producto', 'codigo')->whereNull('deleted_at')],
            ...$this->reglasRelacion($request, 'idProveedor', 'nuevoProveedor', 'proveedor'),
            'cantidad' => ['required', 'integer', 'min:1'],
            'precioCompra' => ['required', 'numeric', 'min:0'],
            '_modal' => ['required', 'in:modalRegistrarIngreso'],
        ]);

        DB::transaction(function () use ($datos) {
            $producto = DB::table('producto')
                ->where('codigo', $datos['codigoProducto'])
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first();
            abort_if(! $producto, 404);
            $idProveedor = $this->resolverRelacion(Proveedor::class, $datos['idProveedor'] ?? null, $datos['nuevoProveedor'] ?? null);
            $totalCompra = $datos['cantidad'] * $datos['precioCompra'];

            $idIngreso = DB::table('ingreso')->insertGetId([
                'fecha' => now(),
                'idProveedor' => $idProveedor,
                'idUsuario' => auth()->user()->idUsuario,
                'totalCompra' => $totalCompra,
            ], 'idIngreso');

            DB::table('detalle_ingreso')->insert([
                'idIngreso' => $idIngreso,
                'codigoProducto' => $producto->codigo,
                'cantidad' => $datos['cantidad'],
                'precioCompra' => $datos['precioCompra'],
                'fechaVencimiento' => null,
            ]);
        });

        return redirect()->route('inventario.index')->with('success', 'Ingreso registrado correctamente.');
    }

    public function registrarSalida(Request $request)
    {
        $datos = $request->validate([
            'codigoProducto' => ['required', 'string', Rule::exists('producto', 'codigo')->whereNull('deleted_at')],
            'motivo' => ['required', Rule::in(['Merma por Vencimiento', 'Merma por Daño'])],
            'cantidad' => ['required', 'integer', 'min:1'],
            '_modal' => ['required', 'in:modalRegistrarSalida'],
        ]);

        DB::transaction(function () use ($datos) {
            $producto = DB::table('producto')
                ->where('codigo', $datos['codigoProducto'])
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first();
            abort_if(! $producto, 404);

            $cantidadIngresada = DB::table('detalle_ingreso')
                ->join('ingreso', 'detalle_ingreso.idIngreso', '=', 'ingreso.idIngreso')
                ->where('detalle_ingreso.codigoProducto', $producto->codigo)
                ->whereNull('detalle_ingreso.deleted_at')
                ->whereNull('ingreso.deleted_at')
                ->sum('detalle_ingreso.cantidad');

            $cantidadSalida = DB::table('detalle_salida')
                ->join('salida', 'detalle_salida.idSalida', '=', 'salida.idSalida')
                ->where('detalle_salida.codigoProducto', $producto->codigo)
                ->whereNull('detalle_salida.deleted_at')
                ->whereNull('salida.deleted_at')
                ->sum('detalle_salida.cantidad');

            $stockDisponible = $cantidadIngresada - $cantidadSalida;
            if ($datos['cantidad'] > $stockDisponible) {
                throw ValidationException::withMessages([
                    'cantidad' => "La cantidad supera el stock disponible ({$stockDisponible}).",
                ]);
            }

            $tipo = DB::table('tipo_salida')
                ->where('nombre', $datos['motivo'])
                ->lockForUpdate()
                ->first();

            if ($tipo) {
                $idTipo = $tipo->idTipo;
                if ($tipo->deleted_at !== null) {
                    DB::table('tipo_salida')->where('idTipo', $idTipo)->update(['deleted_at' => null]);
                }
            } else {
                $idTipo = DB::table('tipo_salida')->insertGetId(['nombre' => $datos['motivo']], 'idTipo');
            }

            $idSalida = DB::table('salida')->insertGetId([
                'fecha' => now(),
                'idTipo' => $idTipo,
                'idUsuario' => auth()->user()->idUsuario,
                'rutCliente' => null,
                'totalSalida' => 0,
            ], 'idSalida');

            DB::table('detalle_salida')->insert([
                'idSalida' => $idSalida,
                'codigoProducto' => $producto->codigo,
                'cantidad' => $datos['cantidad'],
                'precioCobrado' => 0,
            ]);
        });

        return redirect()->route('inventario.index')->with('success', 'Salida por merma registrada correctamente.');
    }

    public function editarProducto(Request $request, $codigo)
    {
        $datos = $request->validate([
            'nombre' => 'required|string|max:150',
            'descripcion' => 'nullable|string',
            ...$this->reglasRelacion($request, 'idCategoria', 'nuevaCategoria', 'categoria'),
            'precioVenta' => 'required|numeric|min:0',
            'imagen' => 'nullable|image|max:2048', // 1. Agregada la validación de la imagen
        ]);

        try {
            DB::transaction(function () use ($request, $codigo, $datos) {

                // 1. Buscar el producto específico
                $producto = Producto::where('codigo', $codigo)->firstOrFail();

                // 2. Actualizar solo los datos del catálogo
                $producto->update([
                    'nombre' => $request->nombre,
                    'descripcion' => $request->descripcion,
                    'idCategoria' => $this->resolverRelacion(Categoria::class, $datos['idCategoria'] ?? null, $datos['nuevaCategoria'] ?? null),
                ]);

                // 3. Consultar el precio activo actual
                $precioActual = ListaPrecio::where('codigoProducto', $codigo)
                    ->orderBy('fechaInicio', 'desc')
                    ->first();

                // 4. Insertar en el historial solo si el precio cambió
                if (! $precioActual || $precioActual->precioVenta != $request->precioVenta) {
                    ListaPrecio::create([
                        'codigoProducto' => $codigo,
                        'precioVenta' => $request->precioVenta,
                        'fechaInicio' => now(),
                    ]);
                }

                // 5. Lógica para actualizar la imagen si se subió una nueva
                if ($request->hasFile('imagen')) {
                    $archivo = $request->file('imagen');
                    $nombreArchivo = time().'_'.$archivo->getClientOriginalName();
                    $archivo->move(public_path('images/productos'), $nombreArchivo);

                    $nuevaRutaImagen = 'images/productos/'.$nombreArchivo;

                    // Buscar si el producto ya tiene una imagen registrada
                    $imagenActual = ImagenProducto::where('codigoProducto', $codigo)->first();

                    if ($imagenActual) {
                        // Eliminar el archivo físico anterior si existe en el servidor
                        if (file_exists(public_path($imagenActual->rutaImagen))) {
                            unlink(public_path($imagenActual->rutaImagen));
                        }

                        // Actualizar el registro en la base de datos
                        $imagenActual->update([
                            'rutaImagen' => $nuevaRutaImagen,
                            'alt' => $request->nombre,
                            'descripcion' => 'Imagen de '.$request->nombre,
                        ]);
                    } else {
                        // Si no tenía imagen previa, se crea un registro nuevo
                        ImagenProducto::create([
                            'rutaImagen' => $nuevaRutaImagen,
                            'codigoProducto' => $codigo,
                            'alt' => $request->nombre,
                            'descripcion' => 'Imagen de '.$request->nombre,
                        ]);
                    }
                }
            });

            return redirect()->back()->with('success', 'Producto editado correctamente.');

        } catch (Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Error al editar el producto: '.$e->getMessage());
        }
    }

    private function esCodigoDuplicado(QueryException $e): bool
    {
        $mensaje = $e->getMessage();

        return str_contains($mensaje, 'UNIQUE constraint failed: producto.codigo')
            || (str_contains($mensaje, 'Duplicate entry') && str_contains($mensaje, 'producto'));
    }

    private function reglasRelacion(Request $request, string $campo, string $nombre, string $tabla): array
    {
        return [
            $campo => ['nullable', Rule::when($request->input($campo) !== 'nuevo', [
                'integer', Rule::exists($tabla, $campo)->whereNull('deleted_at'),
            ])],
            $nombre => ['exclude_unless:'.$campo.',nuevo', 'required', 'string', 'max:100'],
        ];
    }

    /** Se ejecuta dentro de la transacción del producto o ingreso. */
    private function resolverRelacion(string $modelo, mixed $seleccion, ?string $nombre): ?int
    {
        if ($seleccion === null || $seleccion === '') {
            return null;
        }

        if ($seleccion !== 'nuevo') {
            return (int) $modelo::query()->lockForUpdate()->findOrFail($seleccion)->getKey();
        }

        $nombre = trim($nombre);
        $existente = $modelo::query()->whereRaw('LOWER(TRIM(nombre)) = ?', [mb_strtolower($nombre)])
            ->lockForUpdate()->first();

        return (int) ($existente ?? $modelo::create(['nombre' => $nombre]))->getKey();
    }

    public function show(string $codigo)
    {
        try {
            // El signo de interrogación inyecta la variable de forma segura
            $resultado = Producto::conDetalle()->where('producto.codigo', $codigo)->get();

            // Como DB::select devuelve un arreglo, extraemos el primer objeto (el producto)
            $producto = ! empty($resultado) ? $resultado[0] : null;

            return view('inventario.show', compact('producto'));

        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Error: '.$e->getMessage());
        }
    }
}
