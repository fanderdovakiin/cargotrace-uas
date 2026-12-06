<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();      // CGK, SUB, DPS, ...
            $table->string('city', 80);
            $table->string('province', 80)->nullable();
            $table->string('type', 20)->default('city'); // city | port | airport | warehouse
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->timestamps();
        });

        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('tracking_number', 30)->unique();
            $table->string('sender_name', 120);
            $table->string('sender_phone', 30)->nullable();
            $table->string('receiver_name', 120);
            $table->string('receiver_phone', 30)->nullable();
            $table->text('item_description');
            $table->decimal('weight_kg', 8, 2)->default(1);
            $table->unsignedInteger('quantity')->default(1);

            $table->foreignId('origin_location_id')->constrained('locations');
            $table->foreignId('destination_location_id')->constrained('locations');
            $table->foreignId('current_location_id')->nullable()->constrained('locations');

            // pending | picked_up | in_transit | out_for_delivery | delayed | delivered | cancelled
            $table->string('status', 25)->default('pending')->index();
            $table->string('service_type', 20)->default('regular'); // regular | express | cargo

            $table->dateTime('picked_up_at')->nullable();
            $table->dateTime('estimated_delivery_at')->nullable()->index();
            $table->dateTime('delivered_at')->nullable();

            $table->foreignId('customer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'estimated_delivery_at']);
        });

        Schema::create('tracking_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('status', 25);
            $table->string('description');
            $table->dateTime('occurred_at')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['shipment_id', 'occurred_at']);
        });

        Schema::create('exceptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            // weather | customs | damaged | address | vehicle_breakdown | other
            $table->string('type', 30)->index();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('severity', 15)->default('medium'); // low | medium | high
            // open | in_progress | resolved
            $table->string('status', 20)->default('open')->index();
            $table->dateTime('reported_at')->index();
            $table->dateTime('resolved_at')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exceptions');
        Schema::dropIfExists('tracking_events');
        Schema::dropIfExists('shipments');
        Schema::dropIfExists('locations');
    }
};
