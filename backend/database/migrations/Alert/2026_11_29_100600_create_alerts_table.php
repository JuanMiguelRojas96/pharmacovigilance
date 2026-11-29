<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('medication_id');
            $table->foreignId('user_id')->comment('User who triggered the alert')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('alert_channel_id');
            $table->unsignedTinyInteger('alert_status_id');
            $table->text('message')->comment('Snapshot of the content actually sent');
            $table->string('error_message', 500)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            // "Already notified?" lookups from the orders table and the customer view.
            $table->index(['order_id', 'medication_id']);
            $table->index(['customer_id', 'medication_id']);

            // The pair (order, customer) must exist in orders: an alert can
            // never point to an order that belongs to a different customer.
            // It also guarantees the order exists, so no single order_id FK.
            $table->foreign(['order_id', 'customer_id'])
                ->references(['id', 'customer_id'])->on('orders')
                ->restrictOnDelete();
            $table->foreign('customer_id')->references('id')->on('customers')->restrictOnDelete();
            $table->foreign('medication_id')->references('id')->on('medications')->restrictOnDelete();
            $table->foreign('alert_channel_id')->references('id')->on('alert_channels')->restrictOnDelete();
            $table->foreign('alert_status_id')->references('id')->on('alert_statuses')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alerts');
    }
};
