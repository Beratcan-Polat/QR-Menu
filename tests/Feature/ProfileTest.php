<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_panel(): void
    {
        $this->get(route('admin.profile.edit'))->assertRedirect(route('panel'));
        $this->put(route('admin.profile.update'), [])->assertRedirect(route('panel'));
        $this->put(route('admin.profile.password'), [])->assertRedirect(route('panel'));
    }

    public function test_profile_page_and_header_show_profile_link(): void
    {
        $user = User::factory()->create(['name' => 'Admin', 'email' => 'admin@example.com']);
        $this->actingAs($user);

        $this->get(route('admin.profile.edit'))->assertOk()->assertSee('Profil Bilgileri')->assertSee('Şifre Değiştir')->assertSee('admin@example.com')->assertSee(route('admin.profile.edit'), false);
    }

    public function test_admin_can_update_only_own_name_and_email(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $other = User::factory()->create();
        $oldPassword = $user->password;
        $this->actingAs($user);

        $this->put(route('admin.profile.update'), ['name' => 'Yeni Admin', 'email' => 'new@example.com', 'id' => $other->id, 'password' => 'injected-password'])->assertRedirect(route('admin.profile.edit'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Yeni Admin', 'email' => 'new@example.com', 'email_verified_at' => null]);
        $this->assertSame($oldPassword, $user->fresh()->password);
        $this->assertSame($other->email, $other->fresh()->email);
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Yeni Admin');
    }

    public function test_current_email_can_be_kept_without_clearing_verification(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->put(route('admin.profile.update'), ['name' => 'Admin', 'email' => $user->email])->assertRedirect(route('admin.profile.edit'))->assertSessionHasNoErrors();
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_invalid_or_duplicate_profile_data_is_rejected(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($user);

        $this->put(route('admin.profile.update'), ['name' => '', 'email' => 'invalid'])->assertSessionHasErrors(['name', 'email']);
        $this->put(route('admin.profile.update'), ['name' => 'Admin', 'email' => $other->email])->assertSessionHasErrors('email');
        $this->assertSame($user->email, $user->fresh()->email);
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);
        $this->actingAs($user);

        $this->put(route('admin.profile.password'), ['current_password' => 'wrong-password', 'password' => 'new-password', 'password_confirmation' => 'new-password'])->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_new_password_must_be_confirmed_and_long_enough(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);
        $this->actingAs($user);

        $this->put(route('admin.profile.password'), ['current_password' => 'old-password', 'password' => 'new-password', 'password_confirmation' => 'different-password'])->assertSessionHasErrors('password');
        $this->put(route('admin.profile.password'), ['current_password' => 'old-password', 'password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
        $this->put(route('admin.profile.password'), ['current_password' => 'old-password', 'password' => 'old-password', 'password_confirmation' => 'old-password'])->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_long_multibyte_password_is_rejected_without_server_error(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);
        $this->actingAs($user);
        $password = str_repeat('ş', 40);

        $this->put(route('admin.profile.password'), ['current_password' => 'old-password', 'password' => $password, 'password_confirmation' => $password])->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_password_is_hashed_and_login_uses_updated_credentials(): void
    {
        $user = User::factory()->create(['password' => 'old-password', 'email' => 'admin@example.com']);
        $this->actingAs($user);
        $oldRememberToken = $user->remember_token;

        $this->put(route('admin.profile.update'), ['name' => 'Admin', 'email' => 'new@example.com'])->assertSessionHasNoErrors();
        $this->put(route('admin.profile.password'), ['current_password' => 'old-password', 'password' => 'new-password', 'password_confirmation' => 'new-password'])->assertRedirect(route('admin.profile.edit'))->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertTrue(Hash::check('new-password', $user->password));
        $this->assertNotSame('new-password', $user->password);
        $this->assertNotSame($oldRememberToken, $user->remember_token);
        $this->assertAuthenticatedAs($user);
        $this->post(route('logout'))->assertRedirect(route('panel'));
        $this->post(route('panel.store'), ['email' => 'new@example.com', 'password' => 'old-password'])->assertSessionHasErrors('email');
        $this->post(route('panel.store'), ['email' => 'new@example.com', 'password' => 'new-password'])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
    }
}
