<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            $table->unsignedSmallInteger('hold_hours')->default(48); // 0 = من غير إلغاء تلقائي
        });
        Schema::table('order_events', function (Blueprint $table) {
            $table->string('note', 160)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('brands', fn (Blueprint $t) => $t->dropColumn('hold_hours'));
        Schema::table('order_events', fn (Blueprint $t) => $t->dropColumn('note'));
    }
};
