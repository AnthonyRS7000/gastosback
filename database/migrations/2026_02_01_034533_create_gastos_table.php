<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('gastos', function (Blueprint $table) {
            $table->id();

            $table->foreignId('usuario_id')->constrained('usuarios')->onDelete('cascade');
            $table->foreignId('presupuesto_id')->nullable()->constrained('presupuestos')->onDelete('cascade');
            $table->foreignId('tipo_id')->constrained('tipos');

            $table->decimal('monto', 10, 2);
            $table->string('moneda', 3)->default('PEN');
            $table->date('fecha');

            $table->string('descripcion')->nullable();
            $table->string('lugar')->nullable();
            $table->boolean('pagado')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gastos');
    }
};
