<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cortes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_profesor_seccion')
                ->constrained('profesor_seccion')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('numero_corte');
            $table->string('nombre', 100);
            $table->decimal('porcentaje', 5, 2)->default(25.00);
            $table->boolean('estatus')->default(true);
            $table->timestamps();

            $table->unique(['id_profesor_seccion', 'numero_corte'], 'corte_seccion_numero_unico');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cortes');
    }
};
