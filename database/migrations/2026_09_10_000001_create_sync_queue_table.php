<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * New sync_queue table only. Does not alter any existing business tables.
     */
    public function up()
    {
        Schema::create('sync_queue', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('table_name', 64);
            $table->string('record_key', 64);
            $table->string('primary_key', 64)->default('id');
            $table->string('operation', 16); // INSERT | UPDATE | DELETE
            $table->string('status', 20)->default('pending'); // pending | processing | failed
            $table->unsignedInteger('attempts')->default(0);
            $table->unsignedSmallInteger('priority')->default(500);
            $table->text('last_error')->nullable();
            $table->timestamp('locked_at')->nullable();
            $table->string('locked_by', 64)->nullable();
            $table->timestamps();

            $table->unique(['table_name', 'record_key'], 'sync_queue_table_record_unique');
            $table->index(['status', 'priority', 'id'], 'sync_queue_process_idx');
        });
    }

    public function down()
    {
        Schema::dropIfExists('sync_queue');
    }
};
