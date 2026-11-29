<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medications', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            // One medication = one lot (project assumption). The unique index
            // also serves the lot lookup that drives the whole module.
            $table->string('lot_number', 50)->unique();
            $table->string('strength', 50)->nullable();
            $table->string('dosage_form', 50)->nullable();
            $table->date('expiration_date')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medications');
    }
};
