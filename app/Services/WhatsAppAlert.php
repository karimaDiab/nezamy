<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Order;
use App\Support\Nezamy;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * إشعار واتساب لصاحبة البراند عن طريق CallMeBot (مجاني، بيبعت لرقمها هي بس).
 * لو الخدمة وقعت أو الكود غلط، الطلب بيتسجل عادي ونسجّل الغلط يبان في الإعدادات.
 */
class WhatsAppAlert
{
    public const ENDPOINT = 'https://api.callmebot.com/whatsapp.php';

    public function ready(Brand $brand): bool
    {
        return $brand->wa_on && $brand->wa_phone && $brand->wa_key;
    }

    public function newOrder(Order $order): void
    {
        $brand = Brand::find($order->brand_id);
        if (! $brand || ! $this->ready($brand)) {
            return;
        }
        $order = Order::withoutGlobalScopes()->with(['items.product' => fn ($q) => $q->withoutGlobalScopes(), 'items.variant', 'customer' => fn ($q) => $q->withoutGlobalScopes()])->find($order->id);

        $lines = $order->items->map(function ($i) {
            $l = $i->variant->label();

            return '• '.($i->product->name ?? 'منتج').($l !== 'مقاس واحد' ? " ({$l})" : '').' ×'.$i->qty;
        })->join("\n");

        $this->send($brand, implode("\n", array_filter([
            "🛍 طلب جديد #{$order->number} من لينك الطلب",
            "👤 {$order->customer->name} · {$order->customer->phone}",
            '📍 '.trim($order->customer->gov.' - '.$order->customer->address, ' -'),
            $lines,
            '💰 الإجمالي: '.Nezamy::money($order->total()).' ('.($order->payment ?: Nezamy::COD).')',
            $order->notes ? "📝 {$order->notes}" : null,
            'افتحي الطلب: '.route('orders.edit', $order->id),
        ])));
    }

    public function test(Brand $brand): bool
    {
        return $this->send($brand, "✅ رسالة تجربة من نظامي\nإشعارات الطلبات الجديدة لـ {$brand->name} شغالة.");
    }

    /** بيرجّع true لو الخدمة قبلت الرسالة */
    public function send(Brand $brand, string $text): bool
    {
        $error = null;
        try {
            $res = Http::timeout(10)->retry(2, 500, throw: false)->get(self::ENDPOINT, [
                'phone' => self::intl((string) $brand->wa_phone),
                'text' => mb_substr($text, 0, 1500),
                'apikey' => $brand->wa_key,
            ]);
            $body = trim(strip_tags($res->body()));
            if (! $res->successful()) {
                $error = 'الخدمة ردّت بخطأ ('.$res->status().')';
            } elseif (preg_match('/(error|invalid|wrong|not (valid|found|activated|allowed))/i', $body)) {
                $error = 'الخدمة رفضت الرسالة: '.mb_substr($body, 0, 140);
            }
        } catch (\Throwable $e) {
            $error = 'مقدرناش نوصل للخدمة (النت أو الخدمة واقعة)';
            Log::warning('whatsapp alert failed', ['brand' => $brand->id, 'e' => $e->getMessage()]);
        }

        $brand->forceFill(['wa_last_at' => now(), 'wa_last_error' => $error])->saveQuietly();

        return $error === null;
    }

    /** 01012345678 ← +201012345678 */
    public static function intl(string $phone): string
    {
        $d = preg_replace('/\D/', '', $phone);
        if (str_starts_with($d, '01') && strlen($d) === 11) {
            $d = '2'.$d;
        }

        return '+'.$d;
    }
}
