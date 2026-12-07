<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_payments', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_no')->unique();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->date('payment_date');
            $table->decimal('amount', 14, 2);
            $table->string('method', 30)->default('Cash');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'payment_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_payments');
    }
};
