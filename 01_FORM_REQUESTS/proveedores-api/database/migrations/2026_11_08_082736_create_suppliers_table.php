<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();

            $table->enum('person_type', ['individual', 'company']);
            $table->string('rfc', 13)->unique();

            $table->string('full_name')->nullable();
            $table->string('business_name')->nullable();
            $table->string('legal_representative_name')->nullable();

            $table->string('email')->unique();
            $table->string('phone', 20)->nullable();

            $table->date('contract_start_date');
            $table->date('contract_end_date')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suppliers');
    }
};