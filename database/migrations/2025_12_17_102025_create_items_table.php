<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateItemsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('item_name')->unique();
            // $table->foreignId('user_id')->constrained()->onDelete('cascade');
             $table->unsignedBigInteger('createdBy_User_id')->nullable();
             $table->foreign('createdBy_User_id')->references('id')->on('users');
            // $table->string('created_by');
            $table->integer('assignee_id');
            // $table->integer('reporter_id');
            $table->Time('assign_time');
            $table->string('item_description');
            $table->longText('attachment');
            // $table->string('dependencies_id');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('items');
    }
}
