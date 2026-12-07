<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_entries', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_no')->unique();
            $table->foreignId('process_id')->constrained()->restrictOnDelete();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->date('entry_date');
            $table->text('notes')->nullable();
            $table->unsignedInteger('total_std_qty')->default(0);
            $table->unsignedInteger('total_plus_qty')->default(0);
            $table->unsignedInteger('total_qty')->default(0);
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->timestamps();

            $table->index(['process_id', 'entry_date']);
            $table->index(['employee_id', 'entry_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_entries');
    }
};
