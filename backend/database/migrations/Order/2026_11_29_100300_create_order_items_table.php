<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('medication_id');
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price', 10, 2)->comment('Price paid at purchase time');
            $table->timestamps();

            // Declared before the foreign keys so MySQL reuses them instead of
            // creating redundant single-column indexes:
            // - unique(order_id, medication_id) also backs the order_id FK
            // - (medication_id, order_id) backs the medication_id FK and the
            //   lot -> orders lookup.
            $table->unique(['order_id', 'medication_id']);
            $table->index(['medication_id', 'order_id']);

            $table->foreign('order_id')->references('id')->on('orders')->cascadeOnDelete();
            $table->foreign('medication_id')->references('id')->on('medications')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
