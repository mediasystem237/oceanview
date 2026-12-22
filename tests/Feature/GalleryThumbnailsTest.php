<?php

namespace Tests\Feature;

use App\Support\Gallery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GalleryThumbnailsTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('GD sans WebP.');
        }

        $this->dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'gallery-test-'.uniqid();
        mkdir($this->dir);

        $image = imagecreatetruecolor(2000, 1000);
        imagefill($image, 0, 0, imagecolorallocate($image, 20, 90, 160));
        imagejpeg($image, $this->dir.DIRECTORY_SEPARATOR.'gallery-01.jpg', 95);
        file_put_contents($this->dir.DIRECTORY_SEPARATOR.'gallery-02.jpg', 'not an image');
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir.'/{,thumbs/}*', GLOB_BRACE) ?: [] as $file) {
            is_file($file) && unlink($file);
        }
        @rmdir($this->dir.'/thumbs');
        @rmdir($this->dir);
        Gallery::flush();

        parent::tearDown();
    }

    public function test_it_writes_a_smaller_webp_and_reports_unreadable_files(): void
    {
        $this->artisan('gallery:thumbnails', ['--path' => $this->dir, '--width' => 400])->assertFailed();

        $thumb = $this->dir.'/thumbs/gallery-01.webp';
        $this->assertFileExists($thumb);
        $this->assertSame(400, getimagesize($thumb)[0]);
        $this->assertLessThan(filesize($this->dir.'/gallery-01.jpg'), filesize($thumb));
        $this->assertFileDoesNotExist($this->dir.'/thumbs/gallery-02.webp');
    }

    public function test_existing_thumbnails_are_kept_unless_forced(): void
    {
        $this->artisan('gallery:thumbnails', ['--path' => $this->dir]);
        $first = filemtime($this->dir.'/thumbs/gallery-01.webp');
        touch($this->dir.'/thumbs/gallery-01.webp', $first - 100);

        $this->artisan('gallery:thumbnails', ['--path' => $this->dir]);
        $this->assertSame($first - 100, filemtime($this->dir.'/thumbs/gallery-01.webp'), 'Not rebuilt.');

        $this->artisan('gallery:thumbnails', ['--path' => $this->dir, '--force' => true]);
        $this->assertGreaterThan($first - 100, filemtime($this->dir.'/thumbs/gallery-01.webp'));
    }

    public function test_gallery_page_falls_back_to_the_original_without_thumbnails(): void
    {
        Gallery::flush();

        // No thumbnail exists for photo 99: the original is used.
        $this->assertStringEndsWith('images/gallery/gallery-99.jpg', Gallery::thumb(99));
    }

    public function test_gallery_page_renders(): void
    {
        $this->get(route('gallery'))->assertOk()->assertSee('loading="lazy"', false);
    }
}
