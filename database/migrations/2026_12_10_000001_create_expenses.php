<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category', 40);
            $table->decimal('amount', 12, 2);
            $table->string('note', 300)->nullable();
            $table->date('on');
            $table->timestamps();
            $table->index(['brand_id', 'on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
