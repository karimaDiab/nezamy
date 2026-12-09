<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    /** حساب جديد = براند جديد وصاحبته */
    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->email)), 'phone' => trim((string) $request->phone) ?: null]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'brand' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'regex:/^01\d{9}$/', 'unique:users,phone'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], ['phone.regex' => 'اكتبي رقم موبايل مصري صحيح (11 رقم يبدأ بـ 01).']);

        $user = DB::transaction(function () use ($data) {
            $brand = Brand::create(['name' => $data['brand'], 'phone' => $data['phone']]);

            return User::create([
                'brand_id' => $brand->id,
                'role' => 'owner',
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => $data['password'],
            ]);
        });

        event(new Registered($user));
        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('ok', 'أهلاً '.explode(' ', $user->name)[0].' 🎉 حسابك جاهز');
    }
}
