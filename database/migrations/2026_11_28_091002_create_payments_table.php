<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('rental_contract_id')
                ->constrained('rental_contracts')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('recorded_by_user_id')
                ->constrained('users')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('payment_method', 30)->index();
            $table->string('reference_number', 100)->nullable();
            $table->string('status', 25)->default('paid')->index();
            $table->dateTime('paid_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
