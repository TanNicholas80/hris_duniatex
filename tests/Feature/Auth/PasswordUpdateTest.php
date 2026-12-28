<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_update_own_password(): void
    {
        $user = User::factory()->karyawan()->create([
            'password' => Hash::make('oldpassword123'),
        ]);

        $response = $this->actingAs($user)
            ->from('/profile')
            ->put(route('password.update'), [
                'current_password' => 'oldpassword123',
                'password' => 'newpassword456',
                'password_confirmation' => 'newpassword456',
            ]);

        $response->assertRedirect('/profile');
        $response->assertSessionHas('success');
        $this->assertTrue(Hash::check('newpassword456', $user->fresh()->password));
    }

    public function test_password_update_rejects_wrong_current_password(): void
    {
        $user = User::factory()->karyawan()->create([
            'password' => Hash::make('oldpassword123'),
        ]);

        $response = $this->actingAs($user)
            ->from('/profile')
            ->put(route('password.update'), [
                'current_password' => 'incorrect',
                'password' => 'newpassword456',
                'password_confirmation' => 'newpassword456',
            ]);

        $response->assertRedirect('/profile');
        $response->assertSessionHasErrors('current_password', null, 'updatePassword');
        $this->assertTrue(Hash::check('oldpassword123', $user->fresh()->password));
    }
}
