<?php

namespace Tests\Feature;

use App\Models\GalleryPhoto;
use App\Models\HotelSetting;
use App\Models\Partner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Gallery, partners and texts managed from the dashboard. */
class SiteContentTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->manager = User::factory()->create();
    }

    public function test_existing_photos_are_imported_without_duplicates_and_exist_on_disk(): void
    {
        $paths = GalleryPhoto::pluck('path');

        $this->assertCount(51, $paths); // 29 photos, then 17 activity photos and 5 videos
        foreach ($paths as $path) {
            $this->assertFileExists(public_path($path));
        }
        $this->assertCount(51, $paths->map(fn ($path) => md5_file(public_path($path)))->unique());
    }

    public function test_manager_adds_a_photo_shown_on_the_site(): void
    {
        $this->actingAs($this->manager)->post(route('admin.gallery.store'), [
            'new_photos' => [UploadedFile::fake()->image('a.jpg', 1200, 800)],
            'new_category' => 'piscine',
        ])->assertSessionHasNoErrors();

        $photo = GalleryPhoto::latest('id')->first();
        $this->assertSame('piscine', $photo->category);
        Storage::disk('public')->assertExists([$photo->path, $photo->thumb_path]);
        $this->get(route('gallery'))->assertOk()->assertSee('storage/'.$photo->path, false);
    }

    public function test_manager_adds_a_video_played_in_the_gallery(): void
    {
        $this->actingAs($this->manager)->post(route('admin.gallery.store'), [
            'new_photos' => [UploadedFile::fake()->create('clip.mp4', 500, 'video/mp4')],
            'new_category' => 'activites',
        ])->assertSessionHasNoErrors();

        $video = GalleryPhoto::latest('id')->first();
        $this->assertTrue($video->isVideo());
        Storage::disk('public')->assertExists($video->path);
        $this->get(route('gallery'))->assertOk()->assertSee('data-video', false)->assertSee('storage/'.$video->path, false);
    }

    public function test_manager_reorders_captions_and_deletes_photos(): void
    {
        GalleryPhoto::query()->delete();
        Storage::disk('public')->put('gallery/x.jpg', 'x');
        [$a, $b, $c] = collect(['gallery/a.jpg', 'gallery/b.jpg', 'gallery/x.jpg'])
            ->map(fn ($path, $i) => GalleryPhoto::create(['path' => $path, 'sort_order' => $i]))->all();

        $this->actingAs($this->manager)->put(route('admin.gallery.update'), [
            'photos' => [
                $b->id => ['category' => 'restaurant', 'caption' => 'Votre pergola', 'caption_en' => ''],
                $c->id => ['category' => ''],
                $a->id => ['category' => ''],
            ],
            'remove' => [$c->id],
        ])->assertSessionHasNoErrors();

        $this->assertSame([$b->id, $a->id], GalleryPhoto::ordered()->pluck('id')->all());
        Storage::disk('public')->assertMissing('gallery/x.jpg');
        $this->get(route('gallery'))->assertSee('Votre pergola');
    }

    public function test_deleting_a_bundled_photo_keeps_its_file(): void
    {
        $photo = GalleryPhoto::first();

        $this->actingAs($this->manager)->put(route('admin.gallery.update'), [
            'photos' => [$photo->id => ['category' => '']],
            'remove' => [$photo->id],
        ])->assertSessionHasNoErrors();

        $this->assertModelMissing($photo);
        $this->assertFileExists(public_path($photo->path));
    }

    public function test_partners_are_listed_and_can_be_updated(): void
    {
        $this->get(route('about'))->assertOk()->assertSee('Golf Club de Yaoundé')->assertSee('images/partners/hilton.png', false);
        $this->get(route('home'))->assertSee('Nos partenaires');

        $this->actingAs($this->manager)->post(route('admin.partners.store'), [
            'name' => 'Nouveau', 'logo' => UploadedFile::fake()->image('l.png', 300, 100),
        ])->assertSessionHasNoErrors();
        $new = Partner::firstWhere('name', 'Nouveau');
        $oldLogo = $new->logo_path;
        Storage::disk('public')->assertExists($oldLogo);
        $hidden = Partner::firstWhere('name', 'Orca');

        $this->put(route('admin.partners.update'), ['partners' => [
            $new->id => ['name' => 'Renommé', 'is_active' => '1', 'logo' => UploadedFile::fake()->image('m.png', 300, 100)],
            $hidden->id => ['name' => 'Orca'],
        ]])->assertSessionHasNoErrors();

        Storage::disk('public')->assertMissing($oldLogo);
        Storage::disk('public')->assertExists($new->fresh()->logo_path);
        $this->get(route('about'))->assertSee('Renommé')->assertDontSee('Orca');
    }

    public function test_partner_url_cannot_be_a_script(): void
    {
        $this->actingAs($this->manager)->post(route('admin.partners.store'), ['name' => 'X', 'url' => 'javascript://alert(1)'])
            ->assertSessionHasErrors('url');
    }

    public function test_site_texts_are_editable_per_language_and_purified(): void
    {
        $this->get(route('about'))->assertSee('avant les célèbres chutes de la Lobé')->assertSee('profitez pleinement de Kribi');

        $this->actingAs($this->manager)->put(route('admin.settings.update'), [
            'name' => 'Ocean View Kribi',
            'texts' => [
                'hero_title' => ['fr' => 'Mon titre', 'en' => 'My title'],
                'hero_subtitle' => ['fr' => 'Sous-titre maison', 'en' => ''],
                'about_body' => ['fr' => '<p>Bonjour</p><script>alert(1)</script>', 'en' => ''],
            ],
            'leisure' => ['quad'],
            'new_about_image' => UploadedFile::fake()->image('h.jpg', 1600, 900),
        ])->assertSessionHasNoErrors();

        $this->get('/?lang=fr')->assertSee('Mon titre')->assertDontSee('Quad'); // leisure is on the About page only
        $this->get('/?lang=en')->assertSee('My title')->assertSee('Sous-titre maison');
        $this->get(route('about', ['lang' => 'fr']))->assertSee('Bonjour')->assertSee('Quad')->assertDontSee('Billard')->assertDontSee('alert(1)', false)
            ->assertSee('storage/'.HotelSetting::first()->about_image, false);
    }

    public function test_saving_settings_without_texts_keeps_them(): void
    {
        HotelSetting::current()->update(['texts' => ['hero_title' => ['fr' => 'Gardé', 'en' => null]]]);

        $this->actingAs($this->manager)->put(route('admin.settings.update'), ['name' => 'Ocean View Kribi']);

        $this->assertSame('Gardé', HotelSetting::first()->texts['hero_title']['fr']);
    }

    public function test_leaflet_contacts_are_shown(): void
    {
        $this->get(route('contact.create'))
            ->assertSee('+237 683 19 13 31')->assertSee('+237 672 27 65 77')
            ->assertSee('oceanviewkribi@gmail.com')->assertSee('carrefour Tara Plage');
    }

    public function test_admin_pages_render_for_managers_only(): void
    {
        $staff = User::factory()->create(['role' => User::ROLE_STAFF]);
        foreach (['admin.gallery.index', 'admin.partners.index', 'admin.settings.edit'] as $route) {
            $this->actingAs($this->manager)->get(route($route))->assertOk();
            $this->actingAs($staff)->get(route($route))->assertForbidden();
        }
    }

    public function test_migration_replaces_placeholders_but_keeps_what_the_manager_typed(): void
    {
        $migration = require database_path('migrations/2026_12_22_100200_add_site_content_to_hotel_settings_table.php');
        $migration->down();
        DB::table('hotel_settings')->insert([
            'name' => 'Ocean View Kribi',
            'whatsapp' => '237600000000',
            'phone_display' => '+237 699 00 00 00',
            'email' => 'contact@oceanviewkribi.com',
            'services' => json_encode(['laundry']),
        ]);

        $migration->up();

        $settings = HotelSetting::first();
        $this->assertSame('237683191331', $settings->whatsapp);
        $this->assertSame('+237 699 00 00 00', $settings->phone_display);
        $this->assertNull($settings->phone_secondary);
        $this->assertSame('oceanviewkribi@gmail.com', $settings->email);
        $this->assertContains('laundry', $settings->services);
        $this->assertContains('direct_beach', $settings->services);
        $this->assertContains('billiards', $settings->leisure);
    }

    public function test_every_service_and_leisure_has_its_own_icon(): void
    {
        $keys = array_keys(config('amenities.services') + config('amenities.leisure'));
        $icons = config('amenity_icons');

        $this->assertSame([], array_diff($keys, array_keys($icons)));
        $this->assertSame($icons, array_unique($icons));
        $this->get(route('about'))->assertSee($icons['wifi'], false)->assertSee($icons['billiards'], false);
    }
}
