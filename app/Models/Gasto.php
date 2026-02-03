<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Gasto extends Model
{
    protected $fillable = [
        'usuario_id',
        'presupuesto_id',
        'tipo_id',
        'monto',
        'moneda',
        'fecha',
        'descripcion',
        'lugar',
        'pagado',
    ];

    protected $casts = [
        'fecha' => 'date',
        'pagado' => 'boolean',
        'monto' => 'decimal:2',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }

    public function presupuesto(): BelongsTo
    {
        return $this->belongsTo(Presupuesto::class);
    }

    public function tipo(): BelongsTo
    {
        return $this->belongsTo(Tipo::class);
    }
}
