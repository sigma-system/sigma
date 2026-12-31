<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_inscripcion_materia')
                ->constrained('inscripcion_materias')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('id_corte')
                ->constrained('cortes')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->decimal('valor', 5, 2)->default(0.00);
            $table->text('observacion')->nullable();
            $table->boolean('estatus')->default(true);
            $table->timestamps();

            $table->unique(['id_inscripcion_materia', 'id_corte'], 'nota_inscripcion_corte_unico');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notas');
    }
};
