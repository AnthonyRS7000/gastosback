<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('presupuestos', function (Blueprint $table) {
            $table->id();

            // Si usas tabla "usuarios", referencia usuarios. Si usas "users", cambia a ->constrained()
            $table->foreignId('usuario_id')->constrained('usuarios')->onDelete('cascade');

            $table->string('nombre'); // "Viaje Lima 2026"
            $table->decimal('monto_total', 10, 2);
            $table->string('moneda', 3)->default('PEN');
            $table->date('fecha_inicio')->nullable();
            $table->date('fecha_fin')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presupuestos');
    }
};
