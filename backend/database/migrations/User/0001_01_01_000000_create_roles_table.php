<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->tinyIncrements('id');
            $table->string('code', 30)->unique();
            $table->string('name', 50);
            $table->string('description')->nullable();
            $table->timestamps();
        });

        // Reference data: the application cannot work without these rows.
        DB::table('roles')->insert([
            ['code' => 'admin', 'name' => 'Administrator', 'description' => 'Supervises recalls and reviews the audit log.', 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'pharmacist', 'name' => 'Pharmacist', 'description' => 'Searches lots, alerts customers and exports results.', 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'viewer', 'name' => 'Viewer', 'description' => 'Read-only access to orders and customers.', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};
