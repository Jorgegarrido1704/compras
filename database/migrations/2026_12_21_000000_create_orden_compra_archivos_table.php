<?php

// database/migrations/2026_12_21_000000_create_orden_compra_archivos_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orden_compra_archivos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_compra_id')->constrained('ordenes_compra')->cascadeOnDelete();
            $table->string('tipo', 20); // po, factura, evidencia
            $table->string('path');
            $table->string('nombre_original');
            $table->foreignId('subido_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['orden_compra_id', 'tipo']);
        });

        // Lo que hoy está en factura_path en realidad es la PO
        DB::table('ordenes_compra')->whereNotNull('factura_path')->orderBy('id')
            ->each(function ($o) {
                DB::table('orden_compra_archivos')->insert([
                    'orden_compra_id' => $o->id,
                    'tipo' => 'po',
                    'path' => $o->factura_path,
                    'nombre_original' => basename($o->factura_path),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('orden_compra_archivos');
    }
};
