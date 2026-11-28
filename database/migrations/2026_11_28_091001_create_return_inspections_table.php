<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('return_inspections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('rental_contract_id')
                ->unique()
                ->constrained('rental_contracts')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('inspected_by_user_id')
                ->constrained('users')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->unsignedInteger('return_odometer_km');
            $table->string('fuel_level', 30);
            $table->string('condition_status', 30)->index();
            $table->text('damage_notes')->nullable();
            $table->decimal('damage_fee', 12, 2)->default(0);
            $table->unsignedInteger('late_hours')->default(0);
            $table->decimal('late_fee', 12, 2)->default(0);
            $table->dateTime('inspected_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('return_inspections');
    }
};
