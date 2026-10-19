<?php

namespace Tests\Feature;

use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders(): void
    {
        Unit::factory()->count(2)->create();

        $this->get('/')->assertOk();
    }

    public function test_structured_data_is_valid_json_ld(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $match);
        $data = json_decode($match[1] ?? '', true);

        $this->assertSame('https://schema.org', $data['@context'] ?? null);
        $this->assertSame('Hotel', $data['@type']);
    }

    public function test_units_index_renders(): void
    {
        Unit::factory()->count(3)->create();

        $this->get(route('units.index'))->assertOk();
    }

    public function test_units_index_renders_when_empty(): void
    {
        $this->get(route('units.index'))->assertOk();
    }

    public function test_unit_show_page_renders(): void
    {
        $unit = Unit::factory()->create();

        $this->get(route('units.show', $unit))->assertOk();
    }

    public function test_inactive_unit_returns_404(): void
    {
        $unit = Unit::factory()->create(['is_active' => false]);

        $this->get(route('units.show', $unit))->assertNotFound();
    }

    public function test_booking_request_create_page_renders(): void
    {
        $unit = Unit::factory()->create();

        $this->get(route('booking-requests.create', $unit))->assertOk();
    }

    public function test_booking_request_thank_you_page_renders(): void
    {
        $this->get(route('booking-requests.thank-you'))->assertOk();
    }

    public function test_gallery_page_renders(): void
    {
        $this->get(route('gallery'))->assertOk();
    }

    public function test_about_page_renders(): void
    {
        $this->get(route('about'))->assertOk();
    }

    public function test_contact_page_renders(): void
    {
        $this->get(route('contact.create'))->assertOk();
    }

    public function test_sitemap_renders_with_active_units(): void
    {
        Unit::factory()->create(['is_active' => true]);
        Unit::factory()->create(['is_active' => false]);

        $response = $this->get(route('sitemap'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml');
    }

    public function test_robots_txt_is_served(): void
    {
        $this->get('/robots.txt')->assertOk();
    }
}
