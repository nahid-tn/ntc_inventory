
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_allocations', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('sales_received_id');
            $table->unsignedBigInteger('sale_id');
            $table->decimal('amount', 12, 2);
            $table->timestamps();
            $table->foreign('sales_received_id')
                ->references('id')
                ->on('sales_received')
                ->cascadeOnDelete();
            $table->foreign('sale_id')
                ->references('id')
                ->on('sales')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_allocations');
    }
};
