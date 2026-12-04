<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_replacements', function (Blueprint $table) {
            $table->decimal('old_qty', 10, 2)->default(0)->after('qty');
            $table->decimal('old_price', 12, 2)->default(0)->after('old_qty');
            $table->decimal('old_total', 12, 2)->default(0)->after('old_price');
            $table->decimal('price_difference', 12, 2)->default(0)->after('replaceMent_fee');
            $table->decimal('adjustment_total', 12, 2)->default(0)->after('price_difference');
            $table->decimal('received_amount', 12, 2)->default(0)->after('adjustment_total');
            $table->decimal('due_amount', 12, 2)->default(0)->after('received_amount');
            $table->decimal('customer_credit', 12, 2)->default(0)->after('due_amount');
            $table->date('due_date')->nullable()->after('customer_credit');
        });
    }

    public function down(): void
    {
        Schema::table('product_replacements', function (Blueprint $table) {
            $table->dropColumn([
                'sale_detail_id', 'old_qty', 'old_price', 'old_total',
                'price_difference', 'adjustment_total', 'received_amount',
                'due_amount', 'customer_credit', 'due_date'
            ]);
        });
    }
};
