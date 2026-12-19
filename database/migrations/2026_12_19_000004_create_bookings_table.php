<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('booking_code', 40)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('user_name', 120);
            $table->string('nim', 30)->nullable();
            $table->string('whatsapp', 30);
            $table->date('booking_date')->index();
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedTinyInteger('duration_hours');
            $table->unsignedSmallInteger('participants')->default(1);
            $table->string('booking_purpose', 60);
            $table->text('custom_purpose_description')->nullable();
            $table->text('notes')->nullable();
            $table->enum('booking_status', ['PENDING', 'CONFIRMED', 'REJECTED', 'CANCELLED', 'COMPLETED'])->default('PENDING')->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->string('created_by_role', 20)->default('USER');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('booking_source', ['MEMBER', 'ADMIN_MANUAL'])->default('MEMBER');
            $table->string('qr_token', 64)->unique();
            $table->enum('check_in_status', ['NOT_CHECKED_IN', 'CHECKED_IN'])->default('NOT_CHECKED_IN');
            $table->timestamp('check_in_time')->nullable();
            $table->foreignId('checked_in_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('check_out_status', ['NOT_CHECKED_OUT', 'CHECKED_OUT'])->default('NOT_CHECKED_OUT');
            $table->timestamp('check_out_time')->nullable();
            $table->foreignId('checked_out_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('checkout_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('booking_equipment', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('inventory_id')->constrained('inventories')->cascadeOnDelete();
            $table->unique(['booking_id', 'inventory_id']);
        });

        Schema::create('booking_staff', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('users')->cascadeOnDelete();
            $table->unique(['booking_id', 'staff_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_staff');
        Schema::dropIfExists('booking_equipment');
        Schema::dropIfExists('bookings');
    }
};
