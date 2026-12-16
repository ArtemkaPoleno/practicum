<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fleet_units', function (Blueprint $table) {
            $table->id();
            $table->string('plate')->unique();
            $table->string('model');
            $table->string('kind');
            $table->string('kind_label');
            $table->string('image')->nullable();
            $table->json('specs');
            $table->string('price_label');
            $table->string('landing_label');
            $table->string('status')->default('free');
            $table->string('route_key');
            $table->decimal('offset_meters', 10, 1)->default(0);
            $table->unsignedSmallInteger('cruise_speed_kmh')->default(40);
            $table->timestamp('motion_started_at')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('bearing', 6, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fleet_units');
    }
};
