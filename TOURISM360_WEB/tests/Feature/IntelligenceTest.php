<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Role;
use App\Models\User;
use App\Services\Intelligence\CapacityMonitor;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class IntelligenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_records_virtual_occupancy_and_acts_on_alerts_in_assigned_destination(): void
    {
        $this->withoutVite();
        $assigned = $this->destination('Kawasan Pesisir');
        $other = $this->destination('Pantai Lain');
        $manager = $this->userWithRole('destination_manager');
        $otherManager = $this->userWithRole('destination_manager');
        $this->assign($manager, $assigned, 'destination_manager');
        $this->assign($otherManager, $other, 'destination_manager');

        $this->get(route('capacity.index'))->assertRedirect(route('login'));
        $this->actingAs($this->userWithRole('tourist'))->get(route('capacity.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('capacity.index'))->assertOk()
            ->assertSee('Kawasan Pesisir')->assertDontSee('Pantai Lain');
        $this->get(route('capacity.show', $other))->assertNotFound();
        $this->post(route('capacity.readings.store', $other), ['value' => 85])->assertNotFound();

        $record = route('capacity.readings.store', $assigned);
        $show = route('capacity.show', $assigned);
        $this->get($show)->assertOk()->assertSee('Catat pembacaan simulasi');
        $this->post($record, ['value' => -1])->assertSessionHasErrors('value');

        $this->post($record, ['value' => 80])->assertRedirect($show);
        $this->post($record, ['value' => 90])->assertRedirect($show);
        $this->assertDatabaseCount('sensors', 1);
        $this->assertDatabaseCount('sensor_readings', 2);
        $this->assertDatabaseCount('alerts', 1);
        $alert = DB::table('alerts')->sole();
        $transition = route('capacity.alerts.update', [$assigned, $alert->id]);

        $this->get($show)->assertOk()->assertSee('Kapasitas waspada');
        $this->patch(route('capacity.alerts.update', [$other, $alert->id]), ['status' => 'acknowledged'])->assertNotFound();
        $this->actingAs($otherManager)->patch($transition, ['status' => 'acknowledged'])->assertNotFound();
        $this->actingAs($manager)->patch($transition, ['status' => 'acknowledged'])->assertRedirect($show);
        $this->assertDatabaseHas('alerts', ['id' => $alert->id, 'status' => 'acknowledged']);

        $this->post($record, ['value' => 100])->assertRedirect($show);
        $this->assertDatabaseHas('alerts', ['id' => $alert->id, 'status' => 'resolved']);
        $this->assertDatabaseHas('alerts', ['severity' => 'critical', 'status' => 'open']);

        $this->post($record, ['value' => 30])->assertRedirect($show);
        $this->assertDatabaseMissing('alerts', ['status' => 'open']);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $manager->id, 'action' => 'capacity_alert_acknowledged', 'entity_id' => $alert->id]);
    }

    public function test_analyst_can_filter_snapshot_and_export_daily_figures_without_exposing_other_analysts_reports(): void
    {
        $this->withoutVite();
        $this->travelTo(CarbonImmutable::parse('2026-11-27 12:00:00', 'UTC'));
        $destination = $this->destination('Kawasan Pesisir');
        $other = $this->destination('Pantai Lain');
        $tourist = $this->userWithRole('tourist');
        // 16:00 UTC is still the previous day in Jakarta, while 17:15 UTC is the next day.
        $this->booking($tourist, $destination, '2026-11-26 16:00:00', 'cancelled', 1, 'failed', 99999);
        $this->booking($tourist, $destination, '2026-11-26 17:15:00', 'confirmed', 2, 'succeeded', 150001.25);
        $this->booking($tourist, $other, '2026-11-27 08:00:00', 'confirmed', 3, 'succeeded', 50000);
        $manager = $this->userWithRole('destination_manager');
        $this->assign($manager, $destination, 'destination_manager');
        app(CapacityMonitor::class)->record($manager->id, $destination->id, 88);
        $filter = ['days' => 7, 'destination' => $destination->id];
        $analyst = $this->userWithRole('data_analyst');

        $this->actingAs($tourist)->get(route('analytics.index'))->assertForbidden();
        $this->actingAs($analyst)->get(route('analytics.index', $filter))
            ->assertOk()->assertSee('Tren reservasi')->assertSee('Rp150.001,25')->assertDontSee('Rp50.000')
            ->assertSee('Puncak kepadatan virtual')->assertSee('88 orang');

        $this->post(route('analytics.store'), $filter)->assertRedirect();
        $report = DB::table('analytics_runs')->sole();
        $result = json_decode($report->result_json, true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(['bookings' => 2, 'tickets' => 2, 'amount_cents' => 15000125], $result['totals']);
        $this->assertSame(['date' => '2026-11-27', 'bookings' => 1, 'tickets' => 2, 'amount_cents' => 15000125], $result['trend'][6]);
        $reportUrl = route('analytics.show', $report->id);

        $this->get($reportUrl)->assertOk()->assertSee('Rp150.001,25');
        $csv = $this->get(route('analytics.export', $filter))
            ->assertOk()->assertDownload('tourism360-2026-11-21-2026-11-27.csv')->streamedContent();
        $this->assertStringContainsString('2026-11-26,1,0,0.00', $csv);
        $this->assertStringContainsString('2026-11-27,1,2,150001.25,1,88', $csv);

        $this->actingAs($this->userWithRole('data_analyst'))->get($reportUrl)->assertNotFound();
    }

    public function test_public_recommendations_prioritize_matching_published_destinations_without_storing_preferences(): void
    {
        $this->withoutVite();
        $this->destination('Awal Budaya', 'Budaya', 'Bali');
        $this->destination('Pesisir Bahari', 'Bahari', 'Bali');
        $this->destination('Rahasia Bahari', 'Bahari', 'Bali')->update(['status' => 'draft']);

        $this->get(route('recommendations.index', ['category' => 'Bahari', 'province' => 'Bali']))
            ->assertOk()
            ->assertSeeInOrder(['Pilihan destinasi', 'Pesisir Bahari', 'Awal Budaya'])
            ->assertDontSee('Rahasia Bahari');
        $this->assertDatabaseCount('ai_requests', 0);
    }

    private function destination(string $name, string $category = 'Bahari', string $province = 'Bali'): Destination
    {
        return Destination::query()->create([
            'name' => $name,
            'slug' => str($name)->slug()->toString(),
            'category' => $category,
            'province' => $province,
            'lat' => -8.5,
            'lng' => 115.2,
            'capacity' => 100,
            'description' => 'Destinasi untuk pengujian data cerdas.',
            'status' => 'published',
        ]);
    }

    private function userWithRole(string $name): User
    {
        return User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => $name])->id]);
    }

    private function assign(User $user, Destination $destination, string $type): int
    {
        return (int) DB::table('stakeholders')->insertGetId([
            'user_id' => $user->id,
            'destination_id' => $destination->id,
            'type' => $type,
            'name' => $user->name,
        ]);
    }

    private function booking(User $tourist, Destination $destination, string $date, string $status, int $quantity, string $paymentStatus, float $amount): void
    {
        $product = DB::table('products')->insertGetId([
            'stakeholder_id' => $this->assign($this->userWithRole('business_owner'), $destination, 'business'),
            'destination_id' => $destination->id,
            'name' => 'Layanan uji',
            'type' => 'tour',
            'price' => $amount / $quantity,
        ]);
        $slot = DB::table('service_slots')->insertGetId(['product_id' => $product, 'start_at' => now()->addDay(), 'quota' => 20]);
        $booking = DB::table('bookings')->insertGetId([
            'user_id' => $tourist->id,
            'service_slot_id' => $slot,
            'quantity' => $quantity,
            'status' => $status,
            'total' => $amount,
            'created_at' => $date,
        ]);
        DB::table('payments')->insert(['booking_id' => $booking, 'amount' => $amount, 'status' => $paymentStatus, 'simulated_at' => $date]);
    }
}
