<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFieldsToModuleZoneTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('module_zone')) {
            Schema::table('module_zone', function (Blueprint $table) {
                $table->double('service', 23, 2)->nullable()->after('minimum_shipping_charge');
                $table->double('maximum_service', 23, 2)->nullable()->after('service');
                $table->double('cost_per_bag', 23, 2)->nullable()->after('maximum_service');
                $table->double('cost_per_minute', 23, 2)->nullable()->after('cost_per_bag');
                $table->double('cost_of_picktime', 23, 2)->nullable()->after('cost_per_minute');
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasTable('module_zone')) {
            Schema::table('module_zone', function (Blueprint $table) {
                $table->dropColumn(['service', 'maximum_service', 'cost_per_bag', 'cost_per_minute', 'cost_of_picktime']);
            });
        }
    }
}
