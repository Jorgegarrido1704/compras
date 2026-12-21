<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrdenCompraArchivo extends Model
{
    protected $table = 'orden_compra_archivos';

    protected $fillable = ['orden_compra_id', 'tipo', 'path', 'nombre_original', 'subido_por'];
}
