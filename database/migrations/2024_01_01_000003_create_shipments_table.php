<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('shipment_number', 50)->unique();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('carrier_id')->constrained('carriers')->restrictOnDelete();
            $table->foreignId('origin_id')->constrained('locations')->restrictOnDelete();
            $table->foreignId('destination_id')->constrained('locations')->restrictOnDelete();
            
            $table->string('cargo_type'); // e.g. Electronics, Garments, Perishables, Machinery
            $table->decimal('weight_kg', 10, 2);
            $table->decimal('volume_cbm', 10, 2)->nullable();
            
            $table->enum('status', ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'OUT_FOR_DELIVERY', 'DELIVERED', 'CANCELLED'])->default('CREATED');
            
            $table->dateTime('expected_departure');
            $table->dateTime('expected_arrival');
            $table->dateTime('actual_departure')->nullable();
            $table->dateTime('estimated_arrival')->nullable(); // Dynamically updated ETA
            $table->dateTime('actual_arrival')->nullable();
            
            // ETA & Delay Rule Fields (Slide 08 & 23)
            $table->boolean('is_delayed')->default(false);
            $table->integer('delay_minutes')->default(0);
            $table->enum('delay_severity', ['NONE', 'LOW', 'MEDIUM', 'HIGH'])->default('NONE');
            $table->text('delay_reason')->nullable();
            
            $table->foreignId('current_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->decimal('current_latitude', 10, 7)->nullable();
            $table->decimal('current_longitude', 10, 7)->nullable();
            
            $table->text('notes')->nullable();
            $table->timestamps();
            
            $table->index(['status', 'is_delayed']);
            $table->index('shipment_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
