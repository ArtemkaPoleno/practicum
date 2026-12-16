<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            // Кто создал заказ (клиент)
            $table->foreignId('client_id')->constrained('users')->onDelete('cascade');
            
            // Кто выполняет (водитель) — пока может быть NULL
            $table->foreignId('driver_id')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('mode_transport_id')->nullable()->constrained()->nullOnDelete();

            $table->string('cargo_name');
            $table->string('cargo_type')->default('consolidated');
            $table->integer('weight_kg')->nullable();
            $table->boolean('single_location')->default(false);
            $table->string('route_from');
            $table->string('route_to');   
            
            // Координаты
            $table->decimal('route_from_lat', 10, 7);
            $table->decimal('route_from_lng', 10, 7);
            $table->decimal('route_to_lat', 10, 7);
            $table->decimal('route_to_lng', 10, 7); 
            
            // Расстояние и время
            $table->integer('distance_kilometers'); 
            $table->integer('duration_minutes');
            
            $table->integer('price_rub')->nullable();
            $table->integer('cargo_surcharge_rub')->default(0);
            $table->integer('offer_price_rub')->nullable();
            $table->integer('offer_duration_minutes')->nullable();

            $table->enum('status', [
                'pending',      // только создан
                'searching',    // ищет водителя
                'offered',      // водитель предложил цену
                'assigned',     // водитель назначен и клиент согласился
                'in_progress',  // в пути
                'completed',    // выполнен
                'cancelled'     // отменён
            ])->default('pending');
            
            $table->foreignId('vehicle_id')->nullable()->constrained()->onDelete('set null');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
