<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // admin | operator | customer
            $table->string('role', 20)->default('customer')->index()->after('email');
            $table->string('phone', 30)->nullable()->after('role');
            $table->string('company', 120)->nullable()->after('phone');
            $table->boolean('is_active')->default(true)->after('company');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'phone', 'company', 'is_active']);
        });
    }
};
