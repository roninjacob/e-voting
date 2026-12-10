<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_requires_authentication(): void
    {
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_update_name_and_upload_a_profile_photo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create([
            'role' => 'voter',
            'is_verified' => true,
            'is_active' => true,
        ]);

        $this->actingAs($user)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('My profile')
            ->assertSee('name="photo"', false)
            ->assertSee('id="profilePhotoPreview"', false)
            ->assertSee('URL.createObjectURL', false)
            ->assertSee('Maximum file size: 8 MB');

        $this->actingAs($user)->put(route('profile.update'), [
            'name' => 'Updated Student Name',
            'photo' => UploadedFile::fake()->createWithContent(
                'profile.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGNgYGAAAAAEAAH2FzhVAAAAAElFTkSuQmCC')
            ),
        ])->assertRedirect(route('profile.edit'))->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('Updated Student Name', $user->name);
        $this->assertNotNull($user->profile_photo_path);
        Storage::disk('public')->assertExists($user->profile_photo_path);
    }

    public function test_user_can_remove_an_existing_profile_photo(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('profile-photos/old.png', 'old-photo');
        $user = User::factory()->create([
            'role' => 'admin',
            'is_verified' => true,
            'is_active' => true,
            'profile_photo_path' => 'profile-photos/old.png',
        ]);

        $this->actingAs($user)->put(route('profile.update'), [
            'name' => $user->name,
            'remove_photo' => '1',
        ])->assertRedirect(route('profile.edit'));

        $this->assertNull($user->fresh()->profile_photo_path);
        Storage::disk('public')->assertMissing('profile-photos/old.png');
    }
}
