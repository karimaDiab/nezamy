<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** المرحلة الرابعة: لينك الطلب اللي العميلة بتطلب منه بنفسها */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brands', function (Blueprint $t) {
            $t->boolean('shop_open')->default(true);
            $t->decimal('ship_near', 10, 2)->default(50); // القاهرة والجيزة
            $t->decimal('ship_far', 10, 2)->default(70);  // باقي المحافظات
            $t->string('shop_note', 300)->nullable();
        });
        Schema::table('orders', function (Blueprint $t) {
            $t->string('channel', 10)->default('panel'); // panel: من اللوحة، link: من لينك الطلب
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn('channel'));
        Schema::table('brands', fn (Blueprint $t) => $t->dropColumn(['shop_open', 'ship_near', 'ship_far', 'shop_note']));
    }
};
