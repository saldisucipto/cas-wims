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
        Schema::create('order_movements', function (Blueprint $table) {
            $table->id();

            $table->string('order_no', 100)->unique();
            $table->string('order_type')->nullable();
            $table->string('so_status')->nullable()->index();
            $table->string('goods_owner')->nullable()->index();
            $table->string('warehouse_id')->nullable()->index();
            $table->string('consignee_id')->nullable();
            $table->string('consignee_name')->nullable();
            $table->string('release_status')->nullable();
            $table->string('erp_cancel_flag')->nullable();
            $table->dateTime('add_time')->nullable()->index();
            $table->dateTime('order_time')->nullable();
            $table->string('wave_no')->nullable()->index();
            $table->string('so_reference1')->nullable();
            $table->string('so_reference2')->nullable();
            $table->string('so_reference3')->nullable();
            $table->string('awb_no')->nullable();
            $table->string('so_reference5')->nullable();
            $table->text('consignee_address1')->nullable();
            $table->string('consignee_city')->nullable();
            $table->string('door')->nullable();
            $table->string('billing_name')->nullable();
            $table->string('carrier_name')->nullable();
            $table->string('issue_party_name')->nullable();
            $table->string('picking_print_flag')->nullable();
            $table->string('edi_send_flag')->nullable();
            $table->string('follow_up')->nullable();
            $table->string('udf01')->nullable();
            $table->string('udf02')->nullable();
            $table->string('udf03')->nullable();
            $table->string('udf04')->nullable();
            $table->string('udf05')->nullable();
            $table->string('udf06')->nullable();

            $table->timestamps();

            $table->index('order_type');
            $table->index(['add_time', 'warehouse_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_movements');
    }
};
