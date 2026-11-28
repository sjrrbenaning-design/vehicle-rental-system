<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
            $table->string('full_name', 120);
            $table->string('email', 150)->unique();
            $table->string('phone', 40);
            $table->string('license_number', 60)->unique();
            $table->date('license_expiry');
            $table->string('customer_type', 25)->default('regular')->index();
            $table->boolean('is_blacklisted')->default(false)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
