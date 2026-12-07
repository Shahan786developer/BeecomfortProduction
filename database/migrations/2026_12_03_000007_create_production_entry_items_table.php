<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_entry_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_entry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('article_id')->constrained()->restrictOnDelete();
            $table->foreignId('color_id')->constrained()->restrictOnDelete();
            $table->decimal('rate_std', 12, 2)->default(0);
            $table->decimal('rate_plus', 12, 2)->default(0);

            foreach ([32, 34, 36, 38, 40, 42, 44, 46, 48, 50] as $size) {
                $table->unsignedInteger('size_'.$size)->default(0);
            }

            $table->unsignedInteger('std_qty')->default(0);
            $table->unsignedInteger('plus_qty')->default(0);
            $table->unsignedInteger('total_qty')->default(0);
            $table->decimal('amount', 14, 2)->default(0);
            $table->timestamps();

            $table->index(['article_id', 'color_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_entry_items');
    }
};
