<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\User;
use App\Services\DemoSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

class DatabaseSeeder extends Seeder
{
    /**
     * براند تجريبي ببيانات كاملة: demo@nezamy.test / password
     */
    public function run(): void
    {
        $brand = Brand::create(['name' => 'براند تجريبي', 'gov' => 'القاهرة']);
        $user = User::create(['brand_id' => $brand->id, 'role' => 'owner', 'name' => 'كريمة', 'email' => 'demo@nezamy.test', 'phone' => '01000000000', 'password' => 'password']);

        Auth::setUser($user);
        app(DemoSeeder::class)->run();
    }
}
