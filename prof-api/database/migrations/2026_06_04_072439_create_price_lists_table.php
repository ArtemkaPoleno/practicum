<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_lists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mode_transport_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category')->unique();
            $table->string('name');
            $table->decimal('price_per_km', 10, 2)->nullable();
            $table->decimal('price_per_minute', 10, 2)->nullable();
            $table->integer('min_time_minutes')->nullable();
            $table->decimal('landing_price', 10, 2)->nullable();
            $table->decimal('minimal_price', 10, 2)->nullable();
            $table->string('billing_mode')->default('distance');
            $table->decimal('urban_coefficient', 5, 2)->default(1.00);
            $table->decimal('suburban_coefficient', 5, 2)->default(1.00);
            $table->decimal('peak_coefficient', 5, 2)->default(1.00);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_lists');
    }
};
