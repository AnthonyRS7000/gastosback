<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Presupuesto extends Model
{
    protected $fillable = [
        'usuario_id',
        'nombre',
        'monto_total',
        'moneda',
        'fecha_inicio',
        'fecha_fin',
    ];

    protected $casts = [
        'monto_total' => 'decimal:2',
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
    ];

    // Relación con Usuario
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }

    // Relación con Gastos (uno a muchos)
    public function gastos(): HasMany
    {
        return $this->hasMany(Gasto::class);
    }

    // Métodos auxiliares para cálculos
    public function totalGastado()
    {
        return $this->gastos()->sum('monto');
    }

    public function saldoRestante()
    {
        return $this->monto_total - $this->totalGastado();
    }

    public function porcentajeUtilizado()
    {
        if ($this->monto_total <= 0) {
            return 0;
        }
        return round(($this->totalGastado() / $this->monto_total) * 100, 2);
    }
}
