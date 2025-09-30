<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('order_assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('delivery_man_id');
            $table->enum('status', ['assigned', 'accepted', 'rejected', 'timeout', 'expired']);
            $table->timestamp('assigned_at');
            $table->timestamp('responded_at')->nullable();
            $table->integer('attempt_number')->default(1);
            $table->decimal('distance_km', 8, 2)->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
            
            // Foreign keys
            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
            $table->foreign('delivery_man_id')->references('id')->on('delivery_men')->onDelete('cascade');
            
            // Indexes
            $table->index(['order_id', 'status']);
            $table->index(['delivery_man_id', 'status']);
            $table->index(['assigned_at']);
            $table->unique(['order_id', 'delivery_man_id', 'attempt_number']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('order_assignments');
    }
};