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
        Schema::create('driver_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->onDelete('set null');
            $table->boolean('is_online')->default(false); 
            $table->enum('status', ['available', 'busy'])->default('available'); 
            
            // Текущие координаты водителя на карте
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamp('location_updated_at')->nullable();
            
            // Заготовка под демо-кошелек (пригодится на будущее)
            $table->decimal('balance', 10, 2)->default(0.00);
            $table->timestamps();

            // Индексы, чтобы база данных искала водителей со скоростью света
            $table->index(['is_online', 'status']);
            $table->index(['latitude', 'longitude']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('driver_states');
    }
};
