<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('hotel_sale_payments')) {
            Schema::create('hotel_sale_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('hotel_client_id')->nullable()->constrained('hotel_clients')->nullOnDelete();
                $table->foreignId('hotel_sale_id')->nullable()->constrained('hotel_sales')->nullOnDelete();
                $table->string('voucher_no', 50)->unique();
                $table->date('payment_date');
                $table->string('currency', 10)->default('SAR');
                $table->decimal('amount', 14, 2);
                $table->decimal('exchange_rate', 10, 4)->default(1);
                $table->decimal('amount_sar', 14, 2);
                $table->string('payment_method', 50)->default('Cash');
                $table->string('reference_no', 100)->nullable();
                $table->text('narration')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hotel_sale_payments');
    }
};
