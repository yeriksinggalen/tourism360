<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReservationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_tourist_can_reserve_and_receive_one_qr_per_ticket(): void
    {
        $this->withoutVite();
        [$destination, $slot] = $this->slot();
        $tourist = User::factory()->create();
        $request = $this->bookingData($slot, quantity: 2);
        $target = route('reservations.store', $destination);

        $this->actingAs($tourist)->get(route('reservations.create', $destination))
            ->assertOk()->assertSee('Tur pemandu')->assertSee('2 tersisa');

        $this->post($target, $request)->assertRedirect();
        $booking = DB::table('bookings')->sole();
        $show = route('reservations.show', $booking->id);
        $payment = route('reservations.payment', $booking->id);

        $this->post($target, $request)->assertRedirect($show);
        $this->assertDatabaseCount('bookings', 1);
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'total' => 150000.50, 'status' => 'pending']);

        $this->post($payment, ['outcome' => 'succeeded'])->assertRedirect($show);
        $this->post($payment, ['outcome' => 'failed'])->assertRedirect($show);
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'confirmed']);
        $this->assertDatabaseHas('payments', ['booking_id' => $booking->id, 'status' => 'succeeded', 'amount' => 150000.50]);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('tickets', 2);

        $tickets = DB::table('tickets')->orderBy('id')->get();
        $token = Crypt::decryptString($tickets[0]->token_ciphertext);
        $this->assertSame(hash('sha256', $token), $tickets[0]->token_hash);
        $this->assertNotSame($tickets[0]->token_hash, $tickets[1]->token_hash);
        $qr = route('reservations.qr', [$booking->id, $tickets[0]->id]);

        $this->get(route('reservations.index'))->assertOk()->assertSee('Tur pemandu');
        $this->get($show)->assertOk()->assertSee('Tiket simulasi')->assertSee($qr);
        $this->get($qr)->assertOk()->assertHeader('Content-Type', 'image/svg+xml')->assertSee('<svg', false);

        $this->actingAs(User::factory()->create());
        $this->get(route('reservations.index'))->assertOk()->assertDontSee('Tur pemandu');
        $this->get($show)->assertNotFound();
        $this->get($qr)->assertNotFound();
        $this->post($payment, ['outcome' => 'succeeded'])->assertNotFound();
    }

    public function test_quota_is_held_until_a_failed_payment_and_the_failure_is_final(): void
    {
        $this->withoutVite();
        [$destination, $slot] = $this->slot();
        $tourist = User::factory()->create();
        $otherTourist = User::factory()->create();
        $target = route('reservations.store', $destination);

        $this->actingAs($tourist)->post($target, $this->bookingData($slot, quantity: 2))->assertRedirect();
        $booking = DB::table('bookings')->sole();
        $this->actingAs($otherTourist)->post($target, $this->bookingData($slot))->assertSessionHasErrors('quantity');
        $this->assertDatabaseCount('bookings', 1);

        $payment = route('reservations.payment', $booking->id);
        $this->actingAs($tourist)->post($payment, ['outcome' => 'failed'])->assertRedirect();
        $this->post($payment, ['outcome' => 'succeeded'])->assertRedirect();
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'cancelled']);
        $this->assertDatabaseHas('payments', ['booking_id' => $booking->id, 'status' => 'failed']);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('tickets', 0);

        $this->actingAs($otherTourist)->post($target, $this->bookingData($slot, quantity: 2))->assertRedirect();
        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_an_expired_hold_releases_quota_and_can_no_longer_be_confirmed(): void
    {
        $this->withoutVite();
        [$destination, $slot] = $this->slot();
        $tourist = User::factory()->create();
        $target = route('reservations.store', $destination);

        $this->actingAs($tourist)->post($target, $this->bookingData($slot, quantity: 2))->assertRedirect();
        $booking = DB::table('bookings')->sole();

        $this->travel(16)->minutes();

        $this->get(route('reservations.show', $booking->id))->assertOk()->assertSee('Waktu reservasi habis');
        $this->post(route('reservations.payment', $booking->id), ['outcome' => 'succeeded'])->assertRedirect();
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('tickets', 0);
        $this->post($target, $this->bookingData($slot, quantity: 2))->assertRedirect();
        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_reservation_forms_require_an_active_tourist_and_a_published_destination(): void
    {
        $this->withoutVite();
        [$destination] = $this->slot();
        $target = route('reservations.create', $destination);

        $this->get($target)->assertRedirect(route('login'));
        $studentRole = Role::query()->firstOrCreate(['name' => 'student']);
        $this->actingAs(User::factory()->create(['role_id' => $studentRole->id]))->get($target)->assertForbidden();

        $destination->update(['status' => 'draft']);
        $this->actingAs(User::factory()->create())->get($target)->assertNotFound();
    }

    /** @return array{Destination, int} */
    private function slot(): array
    {
        $businessRole = Role::query()->firstOrCreate(['name' => 'business_owner']);
        $owner = User::factory()->create(['role_id' => $businessRole->id]);
        $destination = Destination::query()->create([
            'name' => 'Contoh Destinasi',
            'slug' => 'contoh-destinasi',
            'category' => 'Budaya',
            'province' => 'Bali',
            'lat' => -8.5,
            'lng' => 115.2,
            'capacity' => 100,
            'description' => 'Destinasi untuk pengujian reservasi.',
            'status' => 'published',
        ]);
        $stakeholder = DB::table('stakeholders')->insertGetId([
            'user_id' => $owner->id,
            'destination_id' => $destination->id,
            'type' => 'business',
            'name' => 'Penyedia layanan',
        ]);
        $product = DB::table('products')->insertGetId([
            'stakeholder_id' => $stakeholder,
            'destination_id' => $destination->id,
            'name' => 'Tur pemandu',
            'type' => 'tour',
            'price' => '75000.25',
        ]);
        $slot = DB::table('service_slots')->insertGetId(['product_id' => $product, 'start_at' => now('UTC')->addDay(), 'quota' => 2]);

        return [$destination, (int) $slot];
    }

    /** @return array{service_slot_id: int, quantity: int, request_key: string} */
    private function bookingData(int $slot, int $quantity = 1): array
    {
        return ['service_slot_id' => $slot, 'quantity' => $quantity, 'request_key' => (string) Str::uuid()];
    }
}
