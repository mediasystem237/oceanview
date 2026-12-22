<?php

namespace Tests\Feature;

use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_directions_are_offered_along_the_booking_journey(): void
    {
        $unit = Unit::factory()->create();

        foreach ([route('units.show', $unit), route('booking-requests.create', $unit), route('booking-requests.thank-you'), route('contact.create'), route('about')] as $url) {
            $this->get($url)->assertOk()->assertSee('destination=2.9045622%2C9.9026639', false)->assertSee('cid=9470621968131598948', false);
        }
    }

    public function test_the_manager_can_correct_the_position(): void
    {
        $this->actingAs(User::factory()->create());

        $this->put(route('admin.settings.update'), ['name' => 'Ocean View Kribi', 'coordinates' => 'javascript:1'])->assertSessionHasErrors('coordinates');
        $this->put(route('admin.settings.update'), ['name' => 'Ocean View Kribi', 'coordinates' => '2.91,9.91'])->assertSessionHasNoErrors();

        $this->get(route('contact.create'))->assertSee('destination=2.91%2C9.91', false);
    }
}
