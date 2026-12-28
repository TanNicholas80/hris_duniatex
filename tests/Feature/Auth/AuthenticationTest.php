<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_accessible_and_public_register_does_not_exist(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk ke HRIS')
            ->assertDontSee('Daftar Akun');

        $this->get('/register')->assertNotFound();
    }

    public function test_root_redirects_guests_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_admin_can_login_and_redirects_to_user_management(): void
    {
        $admin = User::factory()->admin()->create([
            'password' => Hash::make('secret123'),
        ]);

        $response = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'secret123',
        ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(route('admin.users.index'));
    }

    public function test_karyawan_can_login_and_redirects_to_my_profile(): void
    {
        $karyawan = User::factory()->karyawan()->create([
            'password' => Hash::make('secret123'),
        ]);

        $response = $this->post('/login', [
            'email' => $karyawan->email,
            'password' => 'secret123',
        ]);

        $this->assertAuthenticatedAs($karyawan);
        $response->assertRedirect(route('profile.edit'));
    }

    public function test_inactive_user_cannot_login(): void
    {
        $inactive = User::factory()->karyawan()->inactive()->create([
            'password' => Hash::make('secret123'),
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => $inactive->email,
            'password' => 'secret123',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
    }

    public function test_user_deactivated_mid_session_is_logged_out_by_active_middleware(): void
    {
        $user = User::factory()->karyawan()->create();

        $this->actingAs($user);
        $user->update(['is_active' => false]);

        $response = $this->get('/profile');

        $this->assertGuest();
        $response->assertRedirect('/login');
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $user = User::factory()->karyawan()->create([
            'password' => Hash::make('secret123'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'secret123',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->karyawan()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/login');
    }
}
