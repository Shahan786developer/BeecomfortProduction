<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('process_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->foreignId('process_id')->constrained()->cascadeOnDelete();
            $table->decimal('rate_std', 12, 2);
            $table->decimal('rate_plus', 12, 2);
            $table->timestamps();

            $table->unique(['article_id', 'process_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('process_rates');
    }
};
