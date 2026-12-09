<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** المرحلة الخامسة: الشحن والتحصيل */
return new class extends Migration
{
    public function up(): void
    {
        // تسوية: لما شركة الشحن تسلّمك فلوس الطلبات اللي حصّلتها
        Schema::create('settlements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('courier', 60);
            $t->decimal('expected', 12, 2); // المفروض يوصل
            $t->decimal('received', 12, 2); // اللي وصل فعلاً
            $t->string('note', 300)->nullable();
            $t->timestamps();
        });
        Schema::table('orders', function (Blueprint $t) {
            $t->foreignId('settlement_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('paid_at')->nullable(); // للتحويلات: الفلوس وصلت
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->dropConstrainedForeignId('settlement_id');
            $t->dropColumn('paid_at');
        });
        Schema::dropIfExists('settlements');
    }
};
