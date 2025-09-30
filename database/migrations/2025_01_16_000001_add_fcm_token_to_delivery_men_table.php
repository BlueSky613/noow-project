<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFcmTokenToDeliveryMenTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('delivery_men', function (Blueprint $table) {
            // Adicionar campo fcm_token se não existir
            if (!Schema::hasColumn('delivery_men', 'fcm_token')) {
                $table->string('fcm_token', 255)->nullable()->after('auth_token');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('delivery_men', function (Blueprint $table) {
            if (Schema::hasColumn('delivery_men', 'fcm_token')) {
                $table->dropColumn('fcm_token');
            }
        });
    }
}