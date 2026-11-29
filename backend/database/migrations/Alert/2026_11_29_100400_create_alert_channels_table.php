<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alert_channels', function (Blueprint $table) {
            $table->tinyIncrements('id');
            $table->string('code', 30)->unique();
            $table->string('name', 50);
            $table->string('description')->nullable();
            $table->timestamps();
        });

        DB::table('alert_channels')->insert([
            ['code' => 'email', 'name' => 'Email', 'description' => 'Recall notice sent by email.', 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'sms', 'name' => 'SMS', 'description' => 'Recall notice sent by text message.', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('alert_channels');
    }
};
