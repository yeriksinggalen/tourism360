<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\User;
use Database\Seeders\DestinationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CatalogWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_filters_by_province_and_keeps_published_reference_links(): void
    {
        $this->seed(DestinationSeeder::class);

        $this->get(route('destinations.index', ['province' => 'Jawa Tengah']))
            ->assertOk()->assertSee('Borobudur')->assertDontSee('Raja Ampat');
        $this->get(route('destinations.show', 'borobudur'))
            ->assertOk()->assertSee('InJourney')->assertSee('Tripadvisor')->assertSee('Tur virtual')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        Destination::query()->where('slug', 'borobudur')->update(['status' => 'archived']);
        $this->get(route('destinations.show', 'borobudur'))->assertNotFound();
    }

    public function test_public_catalog_keeps_its_offline_map_when_external_tiles_are_disabled(): void
    {
        $this->seed(DestinationSeeder::class);
        config()->set('tourism.map_tiles_url', null);

        $this->get(route('destinations.index'))
            ->assertOk()
            ->assertSee('data-destination-map', false)
            ->assertSee('data-tile-url=""', false)
            ->assertSee('data-open-map', false)
            ->assertSee('data-lat="-7.608000" data-lng="110.204000"', false);
    }

    public function test_trip_stops_can_only_be_changed_by_the_tourist_who_owns_the_trip(): void
    {
        $this->seed(DestinationSeeder::class);
        $borobudur = Destination::query()->where('slug', 'borobudur')->firstOrFail();
        $bromo = Destination::query()->where('slug', 'bromo')->firstOrFail();
        $owner = User::factory()->create();

        $create = $this->actingAs($owner)->post(route('itineraries.store'), [
            'title' => 'Kunjungan Jawa Tengah',
            'travel_date' => '2027-01-16',
            'destination_id' => $borobudur->id,
        ]);
        $trip = DB::table('itineraries')->where('user_id', $owner->id)->sole();
        $create->assertRedirect(route('itineraries.show', $trip->id));
        $this->get(route('itineraries.show', $trip->id))->assertOk()->assertSee('Borobudur');
        $this->post(route('itineraries.stops.store', $trip->id), ['destination_id' => $bromo->id, 'visit_time' => '09:00'])
            ->assertRedirect(route('itineraries.show', $trip->id));
        $stop = DB::table('itinerary_items')->where('itinerary_id', $trip->id)->where('sequence', 2)->sole();
        $this->assertSame('2027-01-16 02:00:00', $stop->planned_at);

        $this->actingAs(User::factory()->create())
            ->delete(route('itineraries.stops.destroy', [$trip->id, $stop->id]))->assertNotFound();
        $this->assertDatabaseHas('itinerary_items', ['id' => $stop->id]);
        $this->actingAs($owner)->delete(route('itineraries.stops.destroy', [$trip->id, $stop->id]))->assertRedirect();
        $this->assertDatabaseMissing('itinerary_items', ['id' => $stop->id]);
    }

    public function test_demo_identity_is_blocked_outside_local_even_after_renaming(): void
    {
        $account = User::factory()->create(['is_demo' => true]);

        $this->post(route('login.store'), ['email' => $account->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($account)->get(route('dashboard'))->assertForbidden();
        $this->assertGuest();
    }
}
