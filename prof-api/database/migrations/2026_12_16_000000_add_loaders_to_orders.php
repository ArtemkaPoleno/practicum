<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedTinyInteger('loaders_count')->default(0);
            $table->string('loader_service')->nullable();
            $table->foreignId('loader_id')->nullable()->after('driver_id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('loader_id');
            $table->dropColumn(['loaders_count', 'loader_service']);
        });
    }
};
