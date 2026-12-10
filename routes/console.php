<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('nezamy:expire-holds', function (\App\Services\HoldExpiry $holds) {
    $n = $holds->sweep();
    $this->info($n ? "اتلغى {$n} طلب لينك عدّى وقت حجزه" : 'مفيش حجوزات خلص وقتها');
})->purpose('إلغاء طلبات اللينك اللي متأكدتش في مدة الحجز');

Illuminate\Support\Facades\Schedule::command('nezamy:expire-holds')->everyFifteenMinutes()->withoutOverlapping();
