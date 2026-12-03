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
        Schema::create('backlog_waves', function (Blueprint $table) {
            $table->id();
            $table->string('wave_no')->unique();
            $table->string('goods_owner')->nullable();
            $table->dateTime('add_time')->nullable()->index();
            $table->string('wave_status')->nullable()->index();
            $table->string('description')->nullable();
            $table->string('release_status')->nullable();
            $table->string('priority')->nullable();
            $table->string('wave_rule')->nullable();
            $table->string('wave_group_no')->nullable();
            $table->string('order_type')->nullable();
            $table->string('add_who')->nullable();
            $table->string('carrier_id')->nullable();
            $table->string('task_dispatch_flag')->nullable();
            $table->string('warehouse_id')->nullable()->index();
            $table->string('cross_area')->nullable();
            $table->string('transportation')->nullable();
            $table->string('route')->nullable();
            $table->string('udf01')->nullable();
            $table->string('udf02')->nullable();
            $table->string('udf03')->nullable();
            $table->string('udf04')->nullable();
            $table->string('udf05')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('backlog_waves');
    }
};
