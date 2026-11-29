<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pet_tag', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            // Evita repetir la misma etiqueta en una mascota.
            $table->unique(['pet_id', 'tag_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pet_tag');
    }
};
