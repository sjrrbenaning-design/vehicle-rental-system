<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')
                ->constrained('vehicle_categories')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('plate_number', 25)->unique();
            $table->string('brand', 80);
            $table->string('model', 80);
            $table->unsignedSmallInteger('year');
            $table->decimal('daily_rate', 10, 2);
            $table->unsignedInteger('odometer_km')->default(0);
            $table->string('status', 25)->default('available')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
