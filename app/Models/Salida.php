<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;

class Salida extends Model
{
    use SoftDeletes;

    protected $table = 'salida';

    protected $primaryKey = 'idSalida';

    public $timestamps = false;

    protected $fillable = [
        'fecha',
        'folio',
        'idTipo',
        'idUsuario',
        'rutCliente',
        'totalSalida',
        'claveOperacion',
        'firmaCobro',
        'efectivoRecibido',
        'vuelto',
    ];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'idUsuario', 'idUsuario');
    }

    // Relación correcta hacia los detalles
    public function detalles()
    {
        return $this->hasMany(DetalleSalida::class, 'idSalida', 'idSalida');
    }

    public function tipo()
    {
        return $this->belongsTo(TipoSalida::class, 'idTipo', 'idTipo');
    }

    public function scopeVentas(Builder $query): Builder
    {
        return $query->whereHas('tipo', fn (Builder $tipo) => $tipo->withTrashed()->where('nombre', 'Venta'));
    }

    public function scopeVentasHasta(Builder $query, \Carbon\CarbonInterface $corte): Builder
    {
        return $query->ventas()
            ->where('fecha', '>=', $corte->copy()->startOfDay())
            ->where('fecha', '<=', $corte);
    }

    public function pagos()
    {
        // El primer parámetro es el modelo de los pagos.
        // El segundo es la llave foránea en la tabla de pagos (ej: 'idSalida').
        // El tercero es la llave local en esta tabla (ej: 'idSalida').
        return $this->hasMany(PagoSalida::class, 'idSalida', 'idSalida');
    }
}
