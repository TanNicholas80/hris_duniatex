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

    public function test_admin_can_login_with_employee_code_and_redirects_to_user_management(): void
    {
        $admin = User::factory()->admin()->create([
            'password' => Hash::make('secret123'),
        ]);
        $admin->profile()->create([
            'employee_code' => '000000001',
            'ktp_number' => '3171010000000001',
        ]);

        $response = $this->post('/login', [
            'nik' => '000000001',
            'password' => 'secret123',
        ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(route('admin.users.index'));
    }

    public function test_karyawan_can_login_with_ktp_number_and_redirects_to_my_profile(): void
    {
        $karyawan = User::factory()->karyawan()->create([
            'password' => Hash::make('secret123'),
        ]);
        $karyawan->profile()->create([
            'employee_code' => '000000002',
            'ktp_number' => '3171010000000002',
        ]);

        $response = $this->post('/login', [
            'nik' => '3171010000000002',
            'password' => 'secret123',
        ]);

        $this->assertAuthenticatedAs($karyawan);
        $response->assertRedirect(route('profile.edit'));
    }

    public function test_wna_can_login_with_foreign_national_id(): void
    {
        $wna = User::factory()->karyawan()->create([
            'password' => Hash::make('secret123'),
        ]);
        $wna->profile()->create([
            'employee_code' => '000000003',
            'ktp_number' => 'JP-8899001122',
        ]);

        $response = $this->post('/login', [
            'nik' => 'JP-8899001122',
            'password' => 'secret123',
        ]);

        $this->assertAuthenticatedAs($wna);
        $response->assertRedirect(route('profile.edit'));
    }

    public function test_invalid_nik_format_is_rejected(): void
    {
        $this->from('/login')
            ->post('/login', [
                'nik' => '12345',
                'password' => 'secret123',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('nik');
    }

    public function test_inactive_user_cannot_login(): void
    {
        $inactive = User::factory()->karyawan()->inactive()->create([
            'password' => Hash::make('secret123'),
        ]);
        $inactive->profile()->create([
            'employee_code' => '000000009',
        ]);

        $response = $this->from('/login')->post('/login', [
            'nik' => '000000009',
            'password' => 'secret123',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('nik');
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
        $user->profile()->create([
            'employee_code' => '000000010',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'nik' => '000000010',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('nik');
        }

        $response = $this->post('/login', [
            'nik' => '000000010',
            'password' => 'secret123',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('nik');
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->karyawan()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/login');
    }
}
