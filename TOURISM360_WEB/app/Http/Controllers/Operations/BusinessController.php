<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Services\Operations\Audit;
use App\Services\ReservationService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BusinessController extends Controller
{
    public const PRODUCT_TYPES = [
        'tour' => 'Tur dan pemandu',
        'admission' => 'Tiket masuk',
        'transport' => 'Transportasi',
        'activity' => 'Aktivitas',
        'other' => 'Lainnya',
    ];

    public function index(Request $request, ReservationService $reservations): View
    {
        $userId = (int) $request->user()->id;
        $products = $this->products($userId);
        $slots = $this->slots($userId);
        $orders = $this->orders($userId);
        $tab = match ($request->query('tab')) {
            'jadwal' => 'jadwal',
            'pesanan' => 'pesanan',
            'ulasan' => 'ulasan',
            default => 'layanan',
        };
        $status = $request->query('status');
        $status = in_array($status, ['pending', 'confirmed', 'cancelled', 'completed'], true) ? $status : null;

        $rows = match ($tab) {
            'jadwal' => (clone $slots)->orderByDesc('service_slots.start_at'),
            'pesanan' => (clone $orders)->when($status !== null, fn (Builder $query) => $query->where('bookings.status', $status))->orderByDesc('bookings.id'),
            'ulasan' => (clone $orders)->join('reviews', 'reviews.booking_id', '=', 'bookings.id')
                ->addSelect('reviews.rating', 'reviews.comment', 'reviews.created_at as reviewed_at')
                ->orderByDesc('reviews.id'),
            default => (clone $products)->orderBy('products.name')->orderBy('products.id'),
        };

        return view('operations.business.index', [
            'tab' => $tab,
            'status' => $status,
            'reservations' => $reservations,
            'rows' => $rows->paginate(12)->withQueryString(),
            'activeProducts' => $products->where('products.active', true)->count(),
            'futureSlots' => $slots->where('service_slots.start_at', '>', now('UTC'))->count(),
            'confirmedOrders' => (clone $orders)->whereIn('bookings.status', ['confirmed', 'completed'])->count(),
            'simulatedRevenue' => $orders->join('payments', 'payments.booking_id', '=', 'bookings.id')
                ->where('payments.status', 'succeeded')->sum('payments.amount'),
        ]);
    }

    public function createProduct(Request $request): View
    {
        return view('operations.business.product', [
            'product' => null,
            'assignments' => $this->assignments((int) $request->user()->id)
                ->join('destinations', 'destinations.id', '=', 'stakeholders.destination_id')
                ->orderBy('destinations.name')
                ->get(['stakeholders.id', 'stakeholders.name', 'destinations.name as destination_name']),
        ]);
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $data = $this->productData($request);
        $assignmentId = $request->validate(['stakeholder_id' => ['required', 'integer', 'min:1']])['stakeholder_id'];
        $userId = (int) $request->user()->id;

        DB::transaction(function () use ($userId, $data, $assignmentId): void {
            $assignment = $this->assignments($userId)->where('stakeholders.id', $assignmentId)->lockForUpdate()->first();
            abort_if($assignment === null, 404);

            $id = (int) DB::table('products')->insertGetId($data + [
                'stakeholder_id' => $assignment->id,
                'destination_id' => $assignment->destination_id,
                'created_at' => now('UTC'),
                'updated_at' => now('UTC'),
            ]);
            Audit::record($userId, 'product_created', 'products', $id);
        }, attempts: 3);

        return to_route('operations.business.index')->with('operations_status', 'Layanan disimpan.');
    }

    public function editProduct(Request $request, int $product): View
    {
        $record = $this->products((int) $request->user()->id)->where('products.id', $product)->first();
        abort_if($record === null, 404);

        return view('operations.business.product', ['product' => $record]);
    }

    public function updateProduct(Request $request, int $product): RedirectResponse
    {
        $userId = (int) $request->user()->id;
        $data = $this->productData($request);

        DB::transaction(function () use ($userId, $product, $data): void {
            $record = $this->products($userId)->where('products.id', $product)->lockForUpdate()->first();
            abort_if($record === null, 404);

            DB::table('products')->where('id', $product)->update($data + ['updated_at' => now('UTC')]);
            Audit::record($userId, 'product_updated', 'products', $product);
        }, attempts: 3);

        return to_route('operations.business.index')->with('operations_status', 'Layanan diperbarui.');
    }

    public function createSlot(Request $request): View
    {
        return view('operations.business.slot', [
            'slot' => null,
            'products' => $this->products((int) $request->user()->id)->orderBy('products.name')->get(),
        ]);
    }

    public function storeSlot(Request $request): RedirectResponse
    {
        $userId = (int) $request->user()->id;
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'min:1'],
            'start_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'quota' => ['required', 'integer', 'between:1,1000000'],
        ]);
        $startsAt = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $data['start_at'], 'Asia/Jakarta')?->utc();
        if ($startsAt === null || $startsAt->lte(now('UTC'))) {
            throw ValidationException::withMessages(['start_at' => 'Pilih waktu mulai setelah waktu sekarang.']);
        }

        DB::transaction(function () use ($userId, $data, $startsAt): void {
            $product = $this->products($userId)->where('products.id', $data['product_id'])->lockForUpdate()->first();
            abort_if($product === null, 404);

            if (DB::table('service_slots')->where('product_id', $product->id)->where('start_at', $startsAt)->exists()) {
                throw ValidationException::withMessages(['start_at' => 'Layanan ini sudah memiliki jadwal pada waktu yang sama.']);
            }

            $id = (int) DB::table('service_slots')->insertGetId([
                'product_id' => $product->id,
                'start_at' => $startsAt,
                'quota' => $data['quota'],
                'created_at' => now('UTC'),
                'updated_at' => now('UTC'),
            ]);
            Audit::record($userId, 'slot_created', 'service_slots', $id);
        }, attempts: 3);

        return to_route('operations.business.index', ['tab' => 'jadwal'])->with('operations_status', 'Jadwal disimpan.');
    }

    public function editSlot(Request $request, int $slot): View
    {
        $record = $this->slots((int) $request->user()->id)->where('service_slots.id', $slot)->first();
        abort_if($record === null, 404);

        return view('operations.business.slot', ['slot' => $record]);
    }

    public function updateSlot(Request $request, int $slot, ReservationService $reservations): RedirectResponse
    {
        $userId = (int) $request->user()->id;
        $quantity = $request->validate(['quota' => ['required', 'integer', 'between:1,1000000']])['quota'];

        DB::transaction(function () use ($userId, $slot, $quantity, $reservations): void {
            $record = $this->slots($userId)->where('service_slots.id', $slot)->lockForUpdate()->first();
            abort_if($record === null, 404);

            if (CarbonImmutable::parse($record->start_at, 'UTC')->lte(now('UTC'))) {
                throw ValidationException::withMessages(['quota' => 'Kuota hanya dapat diubah sebelum layanan dimulai.']);
            }

            $reserved = $reservations->reservedQuantityForSlot($slot);
            if ((int) $quantity < $reserved) {
                throw ValidationException::withMessages(['quota' => "Sudah ada {$reserved} tiket yang dipesan atau ditahan."]);
            }

            DB::table('service_slots')->where('id', $slot)->update(['quota' => $quantity, 'updated_at' => now('UTC')]);
            Audit::record($userId, 'slot_quota_updated', 'service_slots', $slot);
        }, attempts: 3);

        return to_route('operations.business.index', ['tab' => 'jadwal'])->with('operations_status', 'Kuota jadwal diperbarui.');
    }

    public function showOrder(Request $request, int $booking, ReservationService $reservations): View
    {
        $record = $this->orders((int) $request->user()->id)->where('bookings.id', $booking)->first();
        abort_if($record === null, 404);

        return view('operations.business.order', [
            'order' => $record,
            'status' => $reservations->status($record),
            'paymentStatus' => DB::table('payments')->where('booking_id', $booking)->value('status'),
            'tickets' => DB::table('tickets')->where('booking_id', $booking)->orderBy('id')
                ->get(['id', 'status', 'checked_in_at']),
        ]);
    }

    public function checkIn(Request $request, int $booking): RedirectResponse
    {
        $code = $request->input('ticket_code');
        $code = is_string($code) ? trim($code) : '';
        $userId = (int) $request->user()->id;

        $result = DB::transaction(function () use ($booking, $code, $userId): string {
            $record = $this->orders($userId)->where('bookings.id', $booking)->lockForUpdate()->first();
            abort_if($record === null, 404);

            $ticket = null;
            if (preg_match('/\Atourism360:ticket:([a-f0-9]{64})\z/', $code, $matches) === 1) {
                $ticket = DB::table('tickets')->where('booking_id', $booking)
                    ->where('token_hash', hash('sha256', $matches[1]))
                    ->lockForUpdate()->first(['id', 'status']);
            }

            if ($ticket === null || $ticket->status !== 'issued' || $record->status !== 'confirmed') {
                Audit::record($userId, 'ticket_check_in_rejected', 'bookings', $booking);

                return $ticket?->status === 'checked_in' ? 'duplicate' : 'invalid';
            }

            DB::table('tickets')->where('id', $ticket->id)->update([
                'status' => 'checked_in',
                'checked_in_at' => now('UTC'),
                'updated_at' => now('UTC'),
            ]);

            $checkedIn = DB::table('tickets')->where('booking_id', $booking)->where('status', 'checked_in')->count();
            if ($checkedIn === (int) $record->quantity) {
                DB::table('bookings')->where('id', $booking)->update(['status' => 'completed', 'updated_at' => now('UTC')]);
            }

            Audit::record($userId, 'ticket_checked_in', 'tickets', (int) $ticket->id);

            return 'success';
        }, attempts: 3);

        $redirect = to_route('operations.business.orders.show', $booking);

        return match ($result) {
            'success' => $redirect->with('operations_status', 'Check-in tiket tercatat.'),
            'duplicate' => $redirect->withErrors(['ticket_code' => 'Tiket ini sudah dipakai untuk check-in.']),
            default => $redirect->withErrors(['ticket_code' => 'Kode QR tidak berlaku untuk pesanan ini.']),
        };
    }

    /** @return array{name: string, type: string, price: string|float|int, active: bool} */
    private function productData(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(array_keys(self::PRODUCT_TYPES))],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:19999999999.99'],
            'active' => ['required', 'boolean'],
        ]);

        return [
            'name' => $data['name'],
            'type' => $data['type'],
            'price' => $data['price'],
            'active' => $request->boolean('active'),
        ];
    }

    private function assignments(int $userId): Builder
    {
        return DB::table('stakeholders')->where('stakeholders.user_id', $userId)->where('stakeholders.type', 'business');
    }

    private function products(int $userId): Builder
    {
        return $this->assignments($userId)
            ->join('products', 'products.stakeholder_id', '=', 'stakeholders.id')
            ->join('destinations', 'destinations.id', '=', 'products.destination_id')
            ->select('products.*', 'destinations.name as destination_name');
    }

    private function slots(int $userId): Builder
    {
        return $this->products($userId)
            ->join('service_slots', 'service_slots.product_id', '=', 'products.id')
            ->select('service_slots.*', 'products.name as product_name', 'destinations.name as destination_name');
    }

    private function orders(int $userId): Builder
    {
        return $this->slots($userId)
            ->join('bookings', 'bookings.service_slot_id', '=', 'service_slots.id')
            ->join('users', 'users.id', '=', 'bookings.user_id')
            ->select('bookings.*', 'products.name as product_name', 'destinations.name as destination_name',
                'service_slots.start_at', 'users.name as customer');
    }
}
