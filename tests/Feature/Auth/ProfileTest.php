<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_from_profile(): void
    {
        $this->get(route('profile.show'))->assertRedirect(route('login'));
    }

    public function test_user_can_view_own_profile(): void
    {
        $user = User::factory()->create(['name' => 'Profil Pengguna']);

        $this->actingAs($user)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Profil Pengguna')
            ->assertSee($user->email);
    }

    public function test_user_can_open_profile_edit_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Ubah Profil')
            ->assertSee('Ubah Password');
    }

    public function test_user_can_update_profile_and_email_verification_is_reset(): void
    {
        $user = User::factory()->create([
            'email' => 'lama@example.test',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => 'Nama Baru',
                'email' => 'baru@example.test',
                'phone' => '08123456789',
            ])
            ->assertRedirect(route('profile.show'));

        $user->refresh();

        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame('baru@example.test', $user->email);
        $this->assertSame('08123456789', $user->phone);
        $this->assertNull($user->email_verified_at);
    }

    public function test_profile_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'dipakai@example.test']);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => $user->name,
                'email' => 'dipakai@example.test',
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_user_can_upload_profile_photo_and_it_is_stored_privately(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'photo' => UploadedFile::fake()->image('avatar.jpg', 400, 400),
            ])
            ->assertRedirect(route('profile.show'));

        $user->refresh();

        $this->assertNotNull($user->photo_path);
        Storage::disk('local')->assertExists($user->photo_path);
    }

    public function test_profile_photo_must_be_a_valid_image(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'photo' => UploadedFile::fake()->create('script.php', 10, 'application/x-php'),
            ])
            ->assertSessionHasErrors('photo');

        $this->assertNull($user->fresh()->photo_path);
    }

    public function test_photo_route_serves_only_authenticated_users_photo(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['photo_path' => 'profile-photos/1/avatar.jpg']);
        Storage::disk('local')->put('profile-photos/1/avatar.jpg', 'fake-image-bytes');

        $this->actingAs($user)
            ->get(route('profile.photo'))
            ->assertOk();
    }

    public function test_user_can_change_password_with_correct_current_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('OldSecret123!')]);

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'OldSecret123!',
                'password' => 'NewSecret123!',
                'password_confirmation' => 'NewSecret123!',
            ])
            ->assertRedirect(route('profile.show'));

        $this->assertTrue(Hash::check('NewSecret123!', $user->fresh()->password));
    }

    public function test_password_change_fails_with_wrong_current_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('OldSecret123!')]);

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'WrongSecret123!',
                'password' => 'NewSecret123!',
                'password_confirmation' => 'NewSecret123!',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('OldSecret123!', $user->fresh()->password));
    }
}
