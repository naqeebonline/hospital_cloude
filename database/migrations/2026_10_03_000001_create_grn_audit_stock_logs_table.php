<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('grn_audit_stock_logs')) {
            return;
        }

        Schema::create('grn_audit_stock_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('audit_id')->index();
            $table->unsignedBigInteger('product_id')->index();
            $table->unsignedBigInteger('store_id')->nullable()->index();
            $table->unsignedBigInteger('gdid')->nullable()->index();
            $table->string('action_type', 20); // reduce | increase
            $table->decimal('quantity_changed', 12, 2)->default(0);
            $table->decimal('before_remaining', 12, 2)->nullable();
            $table->decimal('after_remaining', 12, 2)->nullable();
            $table->decimal('before_sold', 12, 2)->nullable();
            $table->decimal('after_sold', 12, 2)->nullable();
            $table->tinyInteger('before_status')->nullable();
            $table->tinyInteger('after_status')->nullable();
            $table->tinyInteger('is_new_lot')->default(0);
            $table->decimal('before_product_qty', 12, 2)->nullable();
            $table->decimal('after_product_qty', 12, 2)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('undone_at')->nullable();
            $table->unsignedBigInteger('undone_by')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grn_audit_stock_logs');
    }
};
