<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->enum('source', ['local', 'ebay'])->default('local')->index();
            $table->string('external_order_id')->nullable()->unique();
            $table->enum('status', ['pending', 'paid', 'shipped', 'cancelled'])->default('pending')->index();
            $table->string('customer_email')->nullable();
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->timestamp('ordered_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
