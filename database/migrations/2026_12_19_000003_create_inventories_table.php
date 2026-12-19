<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventories', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('equipment_code', 30)->unique();
            $table->string('equipment_name', 120);
            $table->unsignedInteger('quantity')->default(1);
            $table->enum('status', ['Available', 'Maintenance', 'Unavailable'])->default('Available');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventories');
    }
};
