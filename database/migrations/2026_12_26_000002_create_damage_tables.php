<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('damage_entries', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_no')->unique();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->date('entry_date');
            $table->text('notes')->nullable();
            $table->unsignedInteger('total_qty')->default(0);
            $table->timestamps();

            $table->index(['entry_date']);
            $table->index(['employee_id', 'entry_date']);
        });

        Schema::create('damage_entry_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('damage_entry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('article_id')->constrained()->restrictOnDelete();
            $table->foreignId('color_id')->constrained()->restrictOnDelete();

            foreach ([32, 34, 36, 38, 40, 42, 44, 46, 48, 50] as $size) {
                $table->unsignedInteger('size_'.$size)->default(0);
            }

            $table->unsignedInteger('total_qty')->default(0);
            $table->timestamps();

            $table->index(['article_id', 'color_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('damage_entry_items');
        Schema::dropIfExists('damage_entries');
    }
};
