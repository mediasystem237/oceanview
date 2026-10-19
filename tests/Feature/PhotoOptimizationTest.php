<?php

namespace Tests\Feature;

use App\Models\HotelSetting;
use App\Models\Unit;
use App\Models\UnitPhoto;
use App\Models\User;
use App\Services\ImageOptimizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhotoOptimizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function imageSize(string $path): array
    {
        return getimagesize(Storage::disk('public')->path($path));
    }

    public function test_upload_is_resized_and_gets_a_thumbnail(): void
    {
        $stored = app(ImageOptimizer::class)->store(UploadedFile::fake()->image('salon.png', 4000, 3000), 'units');

        $this->assertStringEndsWith('.jpg', $stored['path']);
        [$width, $height, $type] = $this->imageSize($stored['path']);
        $this->assertSame([ImageOptimizer::MAX_WIDTH, 1440, IMAGETYPE_JPEG], [$width, $height, $type]);
        $this->assertSame(ImageOptimizer::THUMB_WIDTH, $this->imageSize($stored['thumb_path'])[0]);
    }

    public function test_small_images_are_not_upscaled(): void
    {
        $stored = app(ImageOptimizer::class)->store(UploadedFile::fake()->image('petit.jpg', 500, 400), 'units');

        $this->assertSame(500, $this->imageSize($stored['path'])[0]);
        $this->assertSame(500, $this->imageSize($stored['thumb_path'])[0]);
    }

    public function test_admin_photo_upload_stores_the_thumbnail_and_removal_deletes_both_files(): void
    {
        $manager = User::factory()->create();
        $unit = Unit::factory()->create();

        $payload = [
            'type' => $unit->type,
            'name_fr' => 'Studio Vue Mer',
            'name_en' => 'Sea View Studio',
            'capacity' => 2,
            'price_per_night' => 25000,
            'is_active' => '1',
        ];

        $this->actingAs($manager)
            ->put(route('admin.units.update', $unit), [...$payload, 'photos' => [UploadedFile::fake()->image('vue.jpg', 2500, 1600)]])
            ->assertSessionHasNoErrors();

        $photo = UnitPhoto::firstOrFail();
        $this->assertNotNull($photo->thumb_path);
        Storage::disk('public')->assertExists([$photo->path, $photo->thumb_path]);

        $this->actingAs($manager)
            ->put(route('admin.units.update', $unit), [...$payload, 'remove_photos' => [$photo->id]])
            ->assertSessionHasNoErrors();

        Storage::disk('public')->assertMissing([$photo->path, $photo->thumb_path]);
    }

    public function test_command_optimizes_existing_photos_and_hero_images(): void
    {
        $original = UploadedFile::fake()->image('ancienne.jpg', 3600, 2400)->store('units', 'public');
        $hero = UploadedFile::fake()->image('hero.jpg', 3600, 2400)->store('hero', 'public');
        $photo = UnitPhoto::create(['unit_id' => Unit::factory()->create()->id, 'path' => $original, 'sort_order' => 1]);
        HotelSetting::current()->update(['hero_images' => [$hero]]);

        $this->artisan('photos:optimize', ['--dry-run' => true])->assertSuccessful();
        $this->assertNull($photo->fresh()->thumb_path);

        $this->artisan('photos:optimize')->assertSuccessful();

        $photo->refresh();
        $this->assertNotNull($photo->thumb_path);
        $this->assertSame(ImageOptimizer::MAX_WIDTH, $this->imageSize($photo->path)[0]);
        $newHero = HotelSetting::current()->hero_images[0];
        $this->assertSame(ImageOptimizer::MAX_WIDTH, $this->imageSize($newHero)[0]);
        Storage::disk('public')->assertMissing([$original, $hero]);

        // Running it again leaves the already optimized hero image alone.
        $this->artisan('photos:optimize')->assertSuccessful();
        $this->assertSame($newHero, HotelSetting::current()->hero_images[0]);
    }
}
