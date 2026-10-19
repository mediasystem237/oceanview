<?php

namespace Tests\Feature;

use App\Models\HotelSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HeroSlideshowTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_uses_default_slides_when_none_uploaded(): void
    {
        $response = $this->get(route('home'))->assertOk();

        foreach (config('hotel.default_hero_images') as $file) {
            $response->assertSee('images/gallery/'.$file, false);
        }
        $response->assertSee('Afficher l\'image 2');
    }

    public function test_manager_can_upload_and_remove_hero_images(): void
    {
        Storage::fake('public');
        $manager = User::factory()->create();

        $this->actingAs($manager)->put(route('admin.settings.update'), [
            'name' => 'Ocean View Kribi',
            'new_hero_images' => [
                UploadedFile::fake()->image('plage.jpg', 1600, 900),
                UploadedFile::fake()->image('piscine.jpg', 1600, 900),
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $images = HotelSetting::first()->hero_images;
        $this->assertCount(2, $images);
        Storage::disk('public')->assertExists($images);

        $this->get(route('home'))->assertSee('storage/'.$images[0], false);

        $this->actingAs($manager)->put(route('admin.settings.update'), [
            'name' => 'Ocean View Kribi',
            'remove_hero_images' => [$images[0]],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame([$images[1]], HotelSetting::first()->hero_images);
        Storage::disk('public')->assertMissing($images[0]);
    }

    public function test_cannot_remove_an_arbitrary_file_path(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->create())->put(route('admin.settings.update'), [
            'name' => 'Ocean View Kribi',
            'remove_hero_images' => ['../../.env'],
        ])->assertSessionHasErrors('remove_hero_images.0');
    }

    public function test_non_image_upload_is_rejected(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->create())->put(route('admin.settings.update'), [
            'name' => 'Ocean View Kribi',
            'new_hero_images' => [UploadedFile::fake()->create('virus.php', 10, 'application/x-php')],
        ])->assertSessionHasErrors('new_hero_images.0');
    }

    public function test_logo_images_are_excluded_from_gallery(): void
    {
        $this->get(route('gallery'))
            ->assertOk()
            ->assertDontSee('gallery-40.jpg', false)
            ->assertDontSee('gallery-42.jpg', false)
            ->assertSee('gallery-41.jpg', false);
    }
}
