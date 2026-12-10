<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            $table->boolean('wa_on')->default(false);
            $table->string('wa_phone', 20)->nullable();
            $table->text('wa_key')->nullable(); // متشفّر
            $table->timestamp('wa_last_at')->nullable();
            $table->string('wa_last_error', 200)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('brands', fn (Blueprint $t) => $t->dropColumn(['wa_on', 'wa_phone', 'wa_key', 'wa_last_at', 'wa_last_error']));
    }
};
