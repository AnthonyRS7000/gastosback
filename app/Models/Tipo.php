<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tipo extends Model
{
    protected $fillable = ['nombre', 'color'];

    public function gastos(): HasMany
    {
        return $this->hasMany(Gasto::class);
    }
}
