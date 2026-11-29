<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pets', function (Blueprint $table) {
            $table->id();

            // Datos básicos de la mascota.
            $table->string('name');
            $table->integer('age');
            $table->string('breed');
            $table->string('color');
            $table->double('weight', 8, 2);
            $table->string('gender');

            // Datos adicionales.
            $table->boolean('is_vaccinated')->default(false);
            $table->date('birth_date');
            $table->string('microchip_number')->unique();

            // Relación entre la mascota y su dueño.
            $table->foreignId('user_id')
                ->constrained('users')
                ->onDelete('cascade');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pets');
    }
};
