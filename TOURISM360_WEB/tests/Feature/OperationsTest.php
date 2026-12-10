<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Destination;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_business_owner_can_manage_own_services_and_preserve_reserved_quota(): void
    {
        $this->withoutVite();
        $owner = $this->account(RoleName::BusinessOwner);
        $otherOwner = $this->account(RoleName::BusinessOwner);
        $destination = $this->destination();
        $assignment = $this->assignment($owner, $destination, 'business');
        $outsideAssignment = $this->assignment($otherOwner, $destination, 'business');
        $productData = [
            'name' => 'Jelajah pesisir',
            'type' => 'tour',
            'price' => '55000.00',
            'active' => '1',
        ];

        $this->actingAs($owner);
        $this->get(route('operations.business.products.create'))->assertOk()->assertSee($destination->name);
        $this->post(route('operations.business.products.store'), $productData + ['stakeholder_id' => $outsideAssignment])->assertNotFound();
        $this->post(route('operations.business.products.store'), $productData + ['stakeholder_id' => $assignment])
            ->assertRedirect(route('operations.business.index'));
        $product = DB::table('products')->sole();
        $this->assertSame($assignment, (int) $product->stakeholder_id);
        $this->get(route('operations.business.index'))->assertOk()->assertSee('Jelajah pesisir');
        $this->get(route('operations.business.products.edit', $product->id))->assertOk();
        $this->put(route('operations.business.products.update', $product->id), ['name' => 'Jelajah pesisir pagi'] + $productData)
            ->assertRedirect(route('operations.business.index'));

        $start = now('Asia/Jakarta')->addDay()->setTime(9, 30);
        $slotData = ['product_id' => $product->id, 'start_at' => $start->format('Y-m-d\TH:i'), 'quota' => 6];
        $this->get(route('operations.business.slots.create'))->assertOk()->assertSee('Jelajah pesisir pagi');
        $this->post(route('operations.business.slots.store'), $slotData)->assertRedirect();
        $this->post(route('operations.business.slots.store'), $slotData)->assertSessionHasErrors('start_at');
        $slot = DB::table('service_slots')->sole();
        $this->assertSame($start->utc()->toDateTimeString(), $slot->start_at);

        $tourist = User::factory()->create();
        $this->booking($tourist, (int) $slot->id, 'confirmed', 2);
        $this->booking($tourist, (int) $slot->id, 'pending', 1);
        $this->get(route('operations.business.index', ['tab' => 'jadwal']))->assertOk()->assertSee('Jelajah pesisir pagi');
        $this->get(route('operations.business.slots.edit', $slot->id))->assertOk();
        $this->put(route('operations.business.slots.update', $slot->id), ['quota' => 2])->assertSessionHasErrors('quota');
        $this->put(route('operations.business.slots.update', $slot->id), ['quota' => 3])->assertRedirect();
        $this->assertDatabaseHas('service_slots', ['id' => $slot->id, 'quota' => 3]);

        $this->actingAs($otherOwner);
        $this->get(route('operations.business.index'))->assertOk()->assertDontSee('Jelajah pesisir pagi');
        $this->get(route('operations.business.products.edit', $product->id))->assertNotFound();
        $this->put(route('operations.business.slots.update', $slot->id), ['quota' => 5])->assertNotFound();
    }

    public function test_check_in_is_scoped_to_the_owner_and_each_qr_code_is_used_once(): void
    {
        $this->withoutVite();
        $owner = $this->account(RoleName::BusinessOwner);
        $otherOwner = $this->account(RoleName::BusinessOwner);
        $destination = $this->destination();
        $stakeholder = $this->assignment($owner, $destination, 'business');
        $product = DB::table('products')->insertGetId([
            'stakeholder_id' => $stakeholder,
            'destination_id' => $destination->id,
            'name' => 'Tur untuk check-in',
            'type' => 'tour',
            'price' => '50000.00',
        ]);
        $slot = (int) DB::table('service_slots')->insertGetId([
            'product_id' => $product,
            'start_at' => now('UTC')->addDay(),
            'quota' => 6,
        ]);
        $booking = $this->booking(User::factory()->create(), $slot, 'confirmed', 2);
        $firstCode = bin2hex(random_bytes(32));
        $secondCode = bin2hex(random_bytes(32));
        $firstTicket = DB::table('tickets')->insertGetId(['booking_id' => $booking, 'token_hash' => hash('sha256', $firstCode), 'status' => 'issued']);
        $secondTicket = DB::table('tickets')->insertGetId(['booking_id' => $booking, 'token_hash' => hash('sha256', $secondCode), 'status' => 'issued']);
        $firstInput = ['ticket_code' => 'tourism360:ticket:'.$firstCode];
        $secondInput = ['ticket_code' => 'tourism360:ticket:'.$secondCode];
        $checkIn = route('operations.business.orders.check-in', $booking);
        $details = route('operations.business.orders.show', $booking);

        $this->actingAs($otherOwner)->get($details)->assertNotFound();
        $this->post($checkIn, $firstInput)->assertNotFound();
        $this->actingAs($owner)->get(route('operations.business.index', ['tab' => 'pesanan']))->assertOk()->assertSee('Tur untuk check-in');
        $this->get($details)->assertOk()->assertSee('Kode hasil pemindaian');

        $this->post($checkIn, ['ticket_code' => 'invalid'])->assertSessionHasErrors('ticket_code');
        $this->assertEmpty(session()->getOldInput('ticket_code'));
        $this->post($checkIn, $firstInput)->assertRedirect($details)->assertSessionHas('operations_status', 'Check-in tiket tercatat.');
        $this->assertDatabaseHas('tickets', ['id' => $firstTicket, 'status' => 'checked_in']);
        $this->assertDatabaseHas('bookings', ['id' => $booking, 'status' => 'confirmed']);
        $this->post($checkIn, $firstInput)->assertSessionHasErrors('ticket_code');
        $this->post($checkIn, $secondInput)->assertRedirect($details);
        $this->assertDatabaseHas('tickets', ['id' => $secondTicket, 'status' => 'checked_in']);
        $this->assertDatabaseHas('bookings', ['id' => $booking, 'status' => 'completed']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'ticket_check_in_rejected', 'entity_id' => $booking, 'user_id' => $owner->id]);
    }

    public function test_destination_manager_can_operate_only_assigned_destinations(): void
    {
        $this->withoutVite();
        $manager = $this->account(RoleName::DestinationManager);
        $destination = $this->destination();
        $outside = $this->destination('Kepulauan Lain', 'kepulauan-lain');
        $this->assignment($manager, $destination, 'destination_manager');
        $complaint = DB::table('complaints')->insertGetId([
            'destination_id' => $destination->id,
            'user_id' => User::factory()->create()->id,
            'description' => 'Akses jalan tertutup sementara.',
        ]);

        $this->actingAs($manager)->get(route('operations.destinations.index'))->assertOk()
            ->assertSee($destination->name)->assertDontSee($outside->name);
        $this->get(route('operations.destinations.edit', $outside))->assertNotFound();
        $this->put(route('operations.destinations.update', $outside), $this->destinationData('Tak boleh diedit'))->assertNotFound();
        $this->get(route('operations.destinations.edit', $destination))->assertOk()->assertSee('Deskripsi publik');
        $this->put(route('operations.destinations.update', $destination), $this->destinationData('Pantai dikelola'))
            ->assertRedirect(route('operations.destinations.edit', $destination));
        $this->assertDatabaseHas('destinations', ['id' => $destination->id, 'name' => 'Pantai dikelola', 'timezone' => 'Asia/Jakarta', 'regency' => 'Bantul']);

        $tab = route('operations.destinations.edit', ['destination' => $destination, 'tab' => 'operasional']);
        $this->get($tab)->assertOk()->assertSee('Akses jalan tertutup sementara.');
        $this->patch(route('operations.destinations.complaints.update', [$destination, $complaint]), ['complaint_status' => 'resolved'])->assertRedirect($tab);
        $this->assertDatabaseHas('complaints', ['id' => $complaint, 'status' => 'resolved']);

        $tourUrl = route('operations.destinations.tours.store', $destination);
        $this->post($tourUrl, ['title' => 'Tur panorama', 'panorama_url' => 'http://example.org/tur'])->assertSessionHasErrors('panorama_url');
        $this->post($tourUrl, ['title' => 'Tur panorama', 'panorama_url' => 'https://example.org/tur'])->assertRedirect($tab);
        $this->get($tab)->assertOk()->assertSee('Tur panorama');

        $this->post(route('operations.destinations.risks.store', $destination), [
            'dimension' => 'Akses darurat',
            'score' => 52,
            'mitigation' => 'Perbarui rambu jalur evakuasi.',
        ])->assertRedirect($tab);
        $this->assertDatabaseHas('risk_assessments', ['destination_id' => $destination->id, 'user_id' => $manager->id, 'score' => 52]);
    }

    public function test_admin_can_manage_account_access_and_assignments_without_removing_own_access(): void
    {
        $this->withoutVite();
        $admin = $this->account(RoleName::SuperAdmin);
        $managerRole = Role::query()->create(['name' => RoleName::DestinationManager->value]);
        $user = User::factory()->create(['name' => 'Calon pengelola']);
        $destination = $this->destination();
        $account = route('operations.admin.users.edit', $user);

        $this->actingAs($user)->get(route('operations.admin.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('operations.admin.index', ['q' => 'Calon pengelola']))
            ->assertOk()->assertSee('Calon pengelola');
        $this->get($account)->assertOk()->assertSee('Simpan akses');
        $this->patch(route('operations.admin.users.update', $admin), ['role' => 'tourist', 'status' => 'suspended'])->assertForbidden();
        $this->patch(route('operations.admin.users.update', $user), ['role' => 'destination_manager', 'status' => 'active'])->assertRedirect($account);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'role_id' => $managerRole->id, 'status' => 'active']);

        $assignmentData = ['destination_id' => $destination->id, 'assignment_name' => 'Unit pengelola pantai'];
        $this->post(route('operations.admin.users.assign', $user), $assignmentData)->assertRedirect($account);
        $this->post(route('operations.admin.users.assign', $user), $assignmentData)->assertRedirect($account);
        $assignment = DB::table('stakeholders')->sole();
        $this->assertSame('destination_manager', $assignment->type);
        $this->get(route('operations.admin.index', ['tab' => 'audit']))->assertOk()->assertSee('Penugasan dibuat');
        $this->delete(route('operations.admin.users.revoke', [$user, $assignment->id]))->assertRedirect($account);
        $this->assertDatabaseCount('stakeholders', 0);

        $this->get(route('operations.admin.destinations.create'))->assertOk()->assertSee('Alamat halaman');
        $this->post(route('operations.admin.destinations.store'), $this->destinationData('Destinasi baru') + ['slug' => 'destinasi-baru'])
            ->assertRedirect(route('operations.admin.index'));
        $this->assertDatabaseHas('destinations', ['slug' => 'destinasi-baru', 'name' => 'Destinasi baru']);
    }

    private function account(RoleName $role): User
    {
        return User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => $role->value])->id]);
    }

    private function destination(string $name = 'Pantai Kencana', string $slug = 'pantai-kencana'): Destination
    {
        return Destination::query()->create($this->destinationData($name) + ['slug' => $slug]);
    }

    /** @return array<string, string|int> */
    private function destinationData(string $name): array
    {
        return [
            'name' => $name,
            'category' => 'Alam',
            'province' => 'Daerah Istimewa Yogyakarta',
            'regency' => 'Bantul',
            'timezone' => 'Asia/Jakarta',
            'official_url' => 'https://example.org/destinasi',
            'lat' => '-8.000',
            'lng' => '110.10',
            'capacity' => 120,
            'description' => 'Contoh profil destinasi untuk menguji operasional.',
            'status' => 'published',
        ];
    }

    private function assignment(User $user, Destination $destination, string $type): int
    {
        return (int) DB::table('stakeholders')->insertGetId([
            'user_id' => $user->id,
            'destination_id' => $destination->id,
            'type' => $type,
            'name' => $user->name,
        ]);
    }

    private function booking(User $user, int $slot, string $status, int $quantity): int
    {
        return (int) DB::table('bookings')->insertGetId([
            'user_id' => $user->id,
            'service_slot_id' => $slot,
            'status' => $status,
            'quantity' => $quantity,
            'total' => $quantity * 50000,
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);
    }
}
