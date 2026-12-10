<?php

namespace App\Support;

/** ثوابت النظام: حالات الطلب، المصادر، طرق الدفع، شركات الشحن، المحافظات */
class Nezamy
{
    public const STATUSES = [
        'new' => ['label' => 'جديد', 'c' => '#3D7BF5', 'bg' => '#E6EEFF'],
        'confirmed' => ['label' => 'اتأكد', 'c' => '#8B5CF6', 'bg' => '#F0EAFF'],
        'prepared' => ['label' => 'اتجهز', 'c' => '#E0900C', 'bg' => '#FFF1D6'],
        'shipping' => ['label' => 'مع الشحن', 'c' => '#FF6B4A', 'bg' => '#FFE7E0'],
        'delivered' => ['label' => 'اتسلّم', 'c' => '#1FAA7C', 'bg' => '#DDF5EC'],
        'returned' => ['label' => 'مرتجع', 'c' => '#E5484D', 'bg' => '#FDE4E4'],
        'cancelled' => ['label' => 'اتلغى', 'c' => '#8A8197', 'bg' => '#EFEBF2'],
    ];

    public const FLOW = ['new', 'confirmed', 'prepared', 'shipping', 'delivered'];

    public const NEXT = [
        'new' => ['confirmed', 'cancelled'],
        'confirmed' => ['prepared', 'cancelled'],
        'prepared' => ['shipping', 'cancelled'],
        'shipping' => ['delivered', 'returned'],
        'delivered' => [],
        'returned' => [],
        'cancelled' => [],
    ];

    /** الحالات اللي القطع فيها خارجة من المخزن */
    public const DEDUCT = ['confirmed', 'prepared', 'shipping', 'delivered'];

    public const OPEN = ['new', 'confirmed', 'prepared', 'shipping'];

    public const SOURCES = ['فيسبوك', 'إنستجرام', 'واتساب', 'تيك توك', 'الموقع', 'أخرى'];

    public const SUPPLIER_KINDS = ['مصنع / ورشة', 'قماش', 'إكسسوارات وخامات', 'تغليف', 'بضاعة جاهزة', 'أخرى'];

    public const ENTRIES = [
        'purchase' => ['label' => 'فاتورة شراء', 'c' => '#E0900C', 'bg' => '#FFF1D6', 'i' => '🧾'],
        'production' => ['label' => 'تصنيع', 'c' => '#0EA5A4', 'bg' => '#D9F4F3', 'i' => '✂'],
        'payment' => ['label' => 'دفعة', 'c' => '#1FAA7C', 'bg' => '#DDF5EC', 'i' => '💸'],
    ];

    public const PROD = [
        'open' => ['label' => 'في التصنيع', 'c' => '#3D7BF5', 'bg' => '#E6EEFF'],
        'done' => ['label' => 'اتقفل ✓', 'c' => '#1FAA7C', 'bg' => '#DDF5EC'],
        'cancelled' => ['label' => 'اتلغى', 'c' => '#8A8494', 'bg' => '#EFECF1'],
    ];

    public const EXPENSES = [
        'إعلانات' => '📣', 'مرتبات' => '👩‍💼', 'إيجار' => '🏠', 'تصوير ومحتوى' => '📸',
        'تغليف' => '🎁', 'شحن ومرتجعات' => '🚚', 'نت وتليفون' => '📶', 'أدوات ومصاريف تشغيل' => '🧰', 'أخرى' => '🧾',
    ];

    public const COD = 'كاش عند الاستلام';

    /** حالة الفلوس: [الاسم، اللون، الخلفية] */
    public const MONEY = [
        'transit' => ['في الطريق', '#3D7BF5', '#E6EEFF'],
        'courier' => ['مع شركة الشحن', '#B87406', '#FFF1D6'],
        'collected' => ['اتحصّل ✓', '#1FAA7C', '#DDF5EC'],
        'awaiting' => ['مستني التحويل', '#B87406', '#FFF1D6'],
        'paid' => ['اتدفع ✓', '#1FAA7C', '#DDF5EC'],
    ];

    public const PAYMENTS = ['كاش عند الاستلام', 'فودافون كاش', 'إنستاباي', 'تحويل بنكي'];

    public const COURIERS = ['بوسطة', 'مايلرز', 'أرامكس', 'J&T', 'مندوب خاص', 'أخرى'];

    public const GOVS = ['القاهرة', 'الجيزة', 'الإسكندرية', 'القليوبية', 'الشرقية', 'الدقهلية', 'الغربية', 'المنوفية', 'البحيرة', 'كفر الشيخ', 'دمياط', 'بورسعيد', 'الإسماعيلية', 'السويس', 'الفيوم', 'بني سويف', 'المنيا', 'أسيوط', 'سوهاج', 'قنا', 'الأقصر', 'أسوان', 'البحر الأحمر', 'الوادي الجديد', 'مطروح', 'شمال سيناء', 'جنوب سيناء'];

    public const PALETTE = ['#FF6B4A', '#8B5CF6', '#1FAA7C', '#3D7BF5', '#E0900C', '#D6457A', '#0EA5A4'];

    public const GRADS = [['#FF6B4A', '#FFB36B'], ['#8B5CF6', '#C4A8FF'], ['#1FAA7C', '#7BDDB8'], ['#3D7BF5', '#8FB6FF'], ['#D6457A', '#FF9EC0'], ['#E0900C', '#FFD27A']];

    public const COLOR_HEX = ['أسود' => '#2A2233', 'اسود' => '#2A2233', 'أبيض' => '#FFFFFF', 'ابيض' => '#FFFFFF', 'أوف وايت' => '#F4EBDD', 'بيج' => '#D9C2A3', 'رمادي' => '#9A98A0', 'كحلي' => '#1E2A55', 'أزرق' => '#3D7BF5', 'لبني' => '#9CC7F2', 'أحمر' => '#E5484D', 'نبيتي' => '#7A1F3D', 'وردي' => '#F7A8C4', 'بينك' => '#F7A8C4', 'موف' => '#B48BD8', 'بنفسجي' => '#8B5CF6', 'أخضر' => '#1FAA7C', 'زيتي' => '#6B7A3A', 'بني' => '#8A5A3B', 'كافيه' => '#A57C5B', 'أصفر' => '#F5C542', 'برتقالي' => '#FF8A3D', 'دهبي' => '#D4A63C', 'فضي' => '#C9CCD3'];

    public const LEVELS = [
        'ok' => ['label' => 'متوفر', 'c' => '#1FAA7C', 'bg' => '#DDF5EC'],
        'part' => ['label' => 'محتاج يتطلب', 'c' => '#B87406', 'bg' => '#FFF1D6'],
        'low' => ['label' => 'قرّب يخلص', 'c' => '#B87406', 'bg' => '#FFF1D6'],
        'out' => ['label' => 'خلص', 'c' => '#E5484D', 'bg' => '#FDE4E4'],
    ];

    public const MOVES = [
        'in' => ['label' => 'توريد', 'c' => '#1FAA7C', 'bg' => '#DDF5EC', 'i' => '↓'],
        'sale' => ['label' => 'اتخصم لطلب', 'c' => '#FF6B4A', 'bg' => '#FFE7E0', 'i' => '↑'],
        'back' => ['label' => 'رجع المخزن', 'c' => '#3D7BF5', 'bg' => '#E6EEFF', 'i' => '↩'],
        'make' => ['label' => 'من التصنيع', 'c' => '#0EA5A4', 'bg' => '#D9F4F3', 'i' => '✂'],
        'adjust' => ['label' => 'جرد', 'c' => '#8B5CF6', 'bg' => '#F0EAFF', 'i' => '✎'],
    ];

    public static function hash(?string $s): int
    {
        $h = 0;
        foreach (mb_str_split((string) $s) as $ch) {
            $h = ($h * 31 + mb_ord($ch)) % 9973;
        }

        return $h;
    }

    public static function colorFor(?string $s): string
    {
        return self::PALETTE[self::hash($s) % count(self::PALETTE)];
    }

    public static function gradFor(?string $s): array
    {
        return self::GRADS[self::hash($s) % count(self::GRADS)];
    }

    public static function colorHex(string $c): string
    {
        return self::COLOR_HEX[$c] ?? self::colorFor($c);
    }

    public static function money($n): string
    {
        $n = round((float) $n, 2);

        return number_format($n, fmod($n, 1) ? 2 : 0).' ج.م';
    }

    public static function initial(?string $s): string
    {
        $s = trim((string) $s);

        return $s === '' ? '؟' : mb_substr($s, 0, 1);
    }

    /** "أسود، بيج , كحلي" → ['أسود','بيج','كحلي'] */
    public static function splitList(?string $s): array
    {
        $parts = preg_split('/[,،\n]+/u', (string) $s);

        return array_values(array_unique(array_filter(array_map('trim', $parts), fn ($x) => $x !== '')));
    }

    /** عدد + اسم معدود بالعربي المصري (1 منتج، 3 منتجات، 11 منتج) */
    public static function count(int $n, string $one, string $many): string
    {
        return $n.' '.($n > 2 && $n < 11 ? $many : $one);
    }
}
