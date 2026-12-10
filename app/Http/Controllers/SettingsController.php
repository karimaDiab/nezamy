<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\DemoSeeder;
use App\Support\Nezamy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public const COLORS = ['#FF6B4A', '#8B5CF6', '#1FAA7C', '#3D7BF5', '#E0900C', '#D6457A', '#0EA5A4', '#21182E'];

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('settings.index', [
            'user' => $user,
            'brand' => $user->brand,
            'team' => $user->brand->users()->orderByRaw("role = 'owner' desc")->orderBy('name')->get(),
            'stats' => ['products' => Product::count(), 'customers' => Customer::count(), 'orders' => Order::count()],
            'colors' => self::COLORS,
        ]);
    }

    public function brand(Request $request): RedirectResponse
    {
        $this->ownerOnly($request);
        $v = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['nullable', 'regex:/^01\d{9}$/'],
            'gov' => ['nullable', Rule::in(Nezamy::GOVS)],
            'bio' => ['nullable', 'string', 'max:300'],
            'facebook' => ['nullable', 'string', 'max:190'],
            'instagram' => ['nullable', 'string', 'max:190'],
            'color' => ['required', Rule::in(self::COLORS)],
        ]);
        $request->user()->brand->update($v);

        return back()->with('ok', 'بيانات البراند اتحفظت ✓');
    }

    public function shop(Request $request): RedirectResponse
    {
        $this->ownerOnly($request);
        $brand = $request->user()->brand;
        $v = $request->validate([
            'slug' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('brands')->ignore($brand->id)],
            'shop_open' => ['boolean'],
            'ship_near' => ['required', 'numeric', 'min:0', 'max:9999'],
            'ship_far' => ['required', 'numeric', 'min:0', 'max:9999'],
            'shop_note' => ['nullable', 'string', 'max:300'],
            'hold_hours' => ['sometimes', 'integer', Rule::in([0, 12, 24, 48, 72])],
        ], ['slug.regex' => 'اللينك يبقى حروف إنجليزي صغيرة وأرقام وشَرطة (-) بس.', 'slug.unique' => 'اللينك ده مستخدم، جرّبي اسم تاني.']);
        $brand->update([...$v, 'shop_open' => $request->boolean('shop_open')]);

        return redirect(route('settings.index').'#shop')->with('ok', 'إعدادات لينك الطلب اتحفظت ✓');
    }

    public function whatsapp(Request $request): RedirectResponse
    {
        $this->ownerOnly($request);
        $brand = $request->user()->brand;
        $v = $request->validate([
            'wa_phone' => ['nullable', 'required_if:wa_on,1', 'regex:/^(01\d{9}|\+?\d{10,15})$/'],
            'wa_key' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9]+$/'],
        ], ['wa_phone.regex' => 'اكتبي رقم الموبايل صح، مثلاً 01012345678.', 'wa_phone.required_if' => 'اكتبي رقم الواتساب اللي هيوصله الإشعار.', 'wa_key.regex' => 'الكود بيبقى أرقام وحروف بس، انسخيه زي ما وصلك.']);

        $brand->wa_phone = $v['wa_phone'] ?? null;
        if (filled($v['wa_key'] ?? null)) {
            $brand->wa_key = $v['wa_key'];
        }
        $brand->wa_on = $request->boolean('wa_on');
        if ($brand->wa_on && ! $brand->wa_key) {
            return back()->withInput()->withErrors(['wa_key' => 'حطّي الكود اللي CallMeBot بعتهولك.']);
        }
        if ($brand->isDirty(['wa_phone', 'wa_key'])) {
            $brand->wa_last_at = null;
            $brand->wa_last_error = null;
        }
        $brand->save();

        return redirect(route('settings.index').'#wa')->with('ok', $brand->wa_on ? 'إشعارات الواتساب اتفعّلت ✓ جرّبي رسالة تجربة' : 'إشعارات الواتساب متوقفة');
    }

    public function whatsappTest(Request $request, \App\Services\WhatsAppAlert $wa): RedirectResponse
    {
        $this->ownerOnly($request);
        $brand = $request->user()->brand;
        if (! $brand->wa_phone || ! $brand->wa_key) {
            return redirect(route('settings.index').'#wa')->with('ok', 'احفظي الرقم والكود الأول');
        }
        $ok = $wa->test($brand);

        return redirect(route('settings.index').'#wa')->with('ok', $ok ? 'رسالة التجربة اتبعتت ✓ بصّي على الواتساب' : 'الرسالة متبعتتش: '.$brand->wa_last_error);
    }

    public function me(Request $request): RedirectResponse
    {
        $user = $request->user();
        $v = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'regex:/^01\d{9}$/', Rule::unique('users')->ignore($user->id)],
        ]);
        $user->update($v);

        return redirect(route('settings.index').'#me')->with('ok', 'بياناتك اتحفظت ✓');
    }

    public function password(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);
        $request->user()->update(['password' => $request->password]);

        return redirect(route('settings.index').'#me')->with('ok', 'الباسورد اتغيّر ✓');
    }

    public function teamStore(Request $request): RedirectResponse
    {
        $this->ownerOnly($request);
        $v = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:190', 'unique:users'],
            'phone' => ['nullable', 'regex:/^01\d{9}$/', 'unique:users'],
            'password' => ['required', Password::min(8)],
        ]);
        User::create([...$v, 'brand_id' => $request->user()->brand_id, 'role' => 'staff']);

        return redirect(route('settings.index').'#team')->with('ok', $v['name'].' اتضافت لفريقك ✓ ابعتيلها الإيميل والباسورد');
    }

    public function teamDestroy(Request $request, User $user): RedirectResponse
    {
        $this->ownerOnly($request);
        abort_unless($user->brand_id === $request->user()->brand_id, 404);
        abort_if($user->isOwner(), 403);
        $user->delete();

        return redirect(route('settings.index').'#team')->with('ok', 'اتشالت من الفريق');
    }

    public function demo(Request $request, DemoSeeder $seeder): RedirectResponse
    {
        $this->ownerOnly($request);
        $seeder->run();

        return redirect()->route('dashboard')->with('ok', 'البيانات التجريبية اتضافت ✨');
    }

    private function ownerOnly(Request $request): void
    {
        abort_unless($request->user()->isOwner(), 403, 'الصلاحية دي لصاحبة البراند بس');
    }
}
