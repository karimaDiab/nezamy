<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_landing_and_is_sent_to_login(): void
    {
        $this->get('/')->assertOk()->assertSee('/register', false);
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_register_creates_brand_and_owner(): void
    {
        $this->post('/register', [
            'name' => 'كريمة', 'brand' => 'بيت الفساتين', 'email' => 'k@test.com', 'phone' => '01011112222',
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertRedirect('/dashboard');

        $user = User::firstWhere('email', 'k@test.com');
        $this->assertAuthenticatedAs($user);
        $this->assertSame('owner', $user->role);
        $this->assertSame('بيت الفساتين', $user->brand->name);
        $this->get('/dashboard')->assertOk()->assertSee('أهلاً بيكي في نظامك');
    }

    public function test_login_with_phone_or_email(): void
    {
        $user = User::factory()->create(['phone' => '01099998888']);

        $this->post('/login', ['login' => '01099998888', 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');

        $this->post('/login', ['login' => $user->email, 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['login' => $user->email, 'password' => 'nope'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }
}
