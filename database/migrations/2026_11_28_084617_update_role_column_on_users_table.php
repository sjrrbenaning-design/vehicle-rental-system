<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('role', 30)->default('staff')->change();
        });

        DB::table('users')
            ->where('role', 'student')
            ->update(['role' => 'staff']);
    }

    public function down(): void
    {
        DB::table('users')
            ->whereNotIn('role', ['admin', 'student'])
            ->update(['role' => 'student']);

        Schema::table('users', function (Blueprint $table): void {
            $table->string('role', 30)->default('student')->change();
        });
    }
};
