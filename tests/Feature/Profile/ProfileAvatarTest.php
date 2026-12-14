<?php

namespace Tests\Feature\Profile;

use App\Http\Controllers\ProfileController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileAvatarTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_upload_a_profile_picture(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('profile.avatar.update'), [
                'avatar' => UploadedFile::fake()->create('avatar.jpg', 120, 'image/jpeg'),
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        $user->refresh();

        $this->assertNotNull($user->avatar_path);
        Storage::disk('local')->assertExists($user->avatar_path);
        $this->assertStringStartsWith('avatars/'.$user->getKey().'/', $user->avatar_path);
    }

    public function test_uploading_a_new_picture_deletes_the_previous_file(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        Storage::disk('local')->put('avatars/'.$user->getKey().'/old.jpg', 'old');
        $user->forceFill(['avatar_path' => 'avatars/'.$user->getKey().'/old.jpg'])->save();

        $this->actingAs($user)
            ->post(route('profile.avatar.update'), [
                'avatar' => UploadedFile::fake()->create('new.png', 100, 'image/png'),
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHasNoErrors();

        $user->refresh();

        Storage::disk('local')->assertMissing('avatars/'.$user->getKey().'/old.jpg');
        Storage::disk('local')->assertExists($user->avatar_path);
    }

    public function test_the_upload_must_be_a_supported_image(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('profile'))
            ->post(route('profile.avatar.update'), [
                'avatar' => UploadedFile::fake()->create('document.pdf', 10, 'application/pdf'),
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHasErrors('avatar');

        $this->assertNull($user->refresh()->avatar_path);
    }

    public function test_the_upload_is_limited_to_the_configured_size(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('profile'))
            ->post(route('profile.avatar.update'), [
                'avatar' => UploadedFile::fake()->create(
                    'large.jpg',
                    ProfileController::AVATAR_MAX_KILOBYTES + 1,
                    'image/jpeg',
                ),
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHasErrors('avatar');

        $this->assertNull($user->refresh()->avatar_path);
    }

    public function test_an_upload_at_the_configured_size_is_accepted(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('profile.avatar.update'), [
                'avatar' => UploadedFile::fake()->create(
                    'limit.jpg',
                    ProfileController::AVATAR_MAX_KILOBYTES,
                    'image/jpeg',
                ),
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHasNoErrors();

        $this->assertNotNull($user->refresh()->avatar_path);
    }

    public function test_the_avatar_route_streams_the_stored_picture(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        Storage::disk('local')->put('avatars/'.$user->getKey().'/a.jpg', 'image-bytes');
        $user->forceFill(['avatar_path' => 'avatars/'.$user->getKey().'/a.jpg'])->save();

        $this->actingAs($user)
            ->get(route('users.avatar', $user))
            ->assertOk();
    }

    public function test_the_avatar_route_returns_not_found_without_a_picture(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('users.avatar', $user))
            ->assertNotFound();
    }

    public function test_the_profile_page_falls_back_to_initials_without_a_picture(): void
    {
        $user = User::factory()->create(['name' => 'Ana Cruz']);

        $this->actingAs($user)
            ->get(route('profile'))
            ->assertOk()
            ->assertSee('Choose profile picture')
            ->assertDontSee('See profile picture')
            ->assertSee('AC')
            ->assertDontSee(route('users.avatar', $user), false);
    }

    public function test_the_profile_page_renders_the_uploaded_picture(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        Storage::disk('local')->put('avatars/'.$user->getKey().'/a.jpg', 'image-bytes');
        $user->forceFill(['avatar_path' => 'avatars/'.$user->getKey().'/a.jpg'])->save();

        $this->actingAs($user)
            ->get(route('profile'))
            ->assertOk()
            ->assertSee('See profile picture')
            ->assertSee('Choose profile picture')
            ->assertSee('avatar-preview', false)
            ->assertSee($user->fresh()->avatarUrl(), false);
    }

    public function test_guests_cannot_upload_a_picture(): void
    {
        Storage::fake('local');

        $this->post(route('profile.avatar.update'), [
            'avatar' => UploadedFile::fake()->create('avatar.jpg', 100, 'image/jpeg'),
        ])->assertRedirect(route('login'));
    }
}
