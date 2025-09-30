<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCmFirebaseTokenToUsersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            // Adicionar campo cm_firebase_token se não existir
            if (!Schema::hasColumn('users', 'cm_firebase_token')) {
                $table->string('cm_firebase_token', 255)->nullable()->after('remember_token');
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
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'cm_firebase_token')) {
                $table->dropColumn('cm_firebase_token');
            }
        });
    }
}