<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alert_statuses', function (Blueprint $table) {
            $table->tinyIncrements('id');
            $table->string('code', 30)->unique();
            $table->string('name', 50);
            $table->string('description')->nullable();
            $table->timestamps();
        });

        DB::table('alert_statuses')->insert([
            ['code' => 'queued', 'name' => 'Queued', 'description' => 'Waiting for the queue worker to send it.', 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'sent', 'name' => 'Sent', 'description' => 'Delivered to the provider successfully.', 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'failed', 'name' => 'Failed', 'description' => 'Delivery failed after all retries.', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('alert_statuses');
    }
};
