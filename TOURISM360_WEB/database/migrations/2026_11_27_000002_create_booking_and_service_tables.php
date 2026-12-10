<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stakeholder_id');
            $table->foreignId('destination_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('type', 50);
            $table->decimal('price', 14, 2);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->foreign(['stakeholder_id', 'destination_id'])
                ->references(['id', 'destination_id'])->on('stakeholders')->restrictOnDelete();
            $table->index(['destination_id', 'active']);
        });

        Schema::create('service_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->dateTime('start_at');
            $table->unsignedInteger('quota');
            $table->timestamps();
            $table->unique(['product_id', 'start_at']);
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('service_slot_id')->constrained()->restrictOnDelete();
            $table->uuid('request_key')->nullable();
            $table->unsignedInteger('quantity');
            $table->decimal('total', 14, 2);
            $table->enum('status', ['pending', 'confirmed', 'cancelled', 'completed'])->default('pending');
            $table->timestamps();
            $table->unique(['user_id', 'request_key']);
            $table->index(['service_slot_id', 'status']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->restrictOnDelete();
            $table->decimal('amount', 14, 2);
            $table->enum('status', ['succeeded', 'failed']);
            $table->dateTime('simulated_at');
            $table->timestamps();
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->text('token_ciphertext')->nullable();
            $table->enum('status', ['issued', 'checked_in', 'void'])->default('issued');
            $table->dateTime('checked_in_at')->nullable();
            $table->timestamps();
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->timestamps();
        });

        Schema::create('itineraries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->date('travel_date');
            $table->timestamps();
            $table->index(['user_id', 'travel_date']);
        });

        Schema::create('itinerary_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('itinerary_id')->constrained()->cascadeOnDelete();
            $table->foreignId('destination_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('sequence');
            $table->dateTime('planned_at')->nullable();
            $table->timestamps();
            $table->unique(['itinerary_id', 'sequence']);
        });

        if (in_array(DB::getDriverName(), ['mariadb', 'mysql', 'pgsql'], true)) {
            DB::statement('ALTER TABLE products ADD CONSTRAINT products_valid_price CHECK (price >= 0)');
            DB::statement('ALTER TABLE bookings ADD CONSTRAINT bookings_valid_quantity_and_total CHECK (quantity > 0 AND total >= 0)');
            DB::statement('ALTER TABLE payments ADD CONSTRAINT payments_valid_amount CHECK (amount >= 0)');
            DB::statement('ALTER TABLE reviews ADD CONSTRAINT reviews_valid_rating CHECK (rating BETWEEN 1 AND 5)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('itinerary_items');
        Schema::dropIfExists('itineraries');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('service_slots');
        Schema::dropIfExists('products');
    }
};
