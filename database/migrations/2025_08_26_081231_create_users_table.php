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
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('f_name')->nullable();
            $table->string('l_name')->nullable();
            $table->string('phone')->unique();
            $table->string('email')->unique()->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('remember_token')->nullable();
            $table->string('cm_firebase_token')->nullable();
            $table->string('image')->nullable();
            $table->boolean('is_phone_verified')->default(0);
            $table->string('login_medium')->nullable();
            $table->string('social_id')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->string('order_count')->default(0);
            $table->decimal('wallet_balance', 24, 3)->default(0);
            $table->decimal('loyalty_point', 24, 3)->default(0);
            $table->string('ref_code')->nullable();
            $table->string('current_language_key')->default('en');
            $table->string('temp_token')->nullable();
            $table->json('interested_module_ids')->nullable();
            $table->boolean('is_email_verified')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
