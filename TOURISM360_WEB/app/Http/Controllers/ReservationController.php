<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Services\ReservationService;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function __construct(private readonly ReservationService $reservations) {}

    public function index(Request $request): View
    {
        return view('reservations.index', [
            'bookings' => $this->ownedBookings((int) $request->user()->id)
                ->orderByDesc('bookings.id')
                ->paginate(10),
            'reservations' => $this->reservations,
        ]);
    }

    public function create(Destination $destination): View
    {
        abort_unless($destination->status === 'published', 404);

        return view('reservations.create', [
            'destination' => $destination,
            'slots' => $this->reservations->availableSlots($destination),
            'requestKey' => (string) Str::uuid(),
        ]);
    }

    public function store(Request $request, Destination $destination): RedirectResponse
    {
        abort_unless($destination->status === 'published', 404);
        abort_unless(config('tourism.reservation_simulation'), 404);

        $data = $request->validate([
            'service_slot_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.ReservationService::MAX_QUANTITY],
            'request_key' => ['required', 'uuid'],
        ]);

        $booking = $this->reservations->reserve(
            $destination,
            (int) $request->user()->id,
            (int) $data['service_slot_id'],
            (int) $data['quantity'],
            $data['request_key'],
        );

        return to_route('reservations.show', $booking);
    }

    public function show(Request $request, int $booking): View
    {
        $reservation = $this->ownedBookings((int) $request->user()->id)->where('bookings.id', $booking)->first();
        abort_if($reservation === null, 404);

        return view('reservations.show', [
            'booking' => $reservation,
            'status' => $this->reservations->status($reservation),
            'holdEndsAt' => $this->reservations->holdEndsAt($reservation),
            'review' => $reservation->status === 'completed' ? DB::table('reviews')->where('booking_id', $booking)->first() : null,
            'tickets' => DB::table('tickets')->where('booking_id', $booking)->orderBy('id')
                ->get(['id', 'status', 'checked_in_at']),
        ]);
    }

    public function simulatePayment(Request $request, int $booking): RedirectResponse
    {
        abort_unless(config('tourism.reservation_simulation'), 404);

        $data = $request->validate(['outcome' => ['required', Rule::in(['succeeded', 'failed'])]]);
        $outcome = $this->reservations->simulatePayment((int) $request->user()->id, $booking, $data['outcome']);

        return to_route('reservations.show', $booking)->with('reservation_message', match ($outcome) {
            'succeeded' => __('Simulation succeeded. Your ticket has been issued.'),
            'failed' => __('Simulation failed. The reservation was cancelled and its quota released.'),
            'expired' => __('The reservation window ended. Please choose another time.'),
            default => __('This reservation has already been processed.'),
        });
    }

    public function qr(Request $request, int $booking, int $ticket): Response
    {
        $tokenCiphertext = DB::table('tickets')
            ->join('bookings', 'bookings.id', '=', 'tickets.booking_id')
            ->where('tickets.id', $ticket)
            ->where('tickets.booking_id', $booking)
            ->where('tickets.status', 'issued')
            ->where('bookings.user_id', $request->user()->id)
            ->value('tickets.token_ciphertext');

        abort_if($tokenCiphertext === null, 404);

        $writer = new Writer(new ImageRenderer(new RendererStyle(192), new SvgImageBackEnd));
        $svg = $writer->writeString('tourism360:ticket:'.Crypt::decryptString($tokenCiphertext));

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function ownedBookings(int $userId): Builder
    {
        return DB::table('bookings')
            ->join('service_slots', 'service_slots.id', '=', 'bookings.service_slot_id')
            ->join('products', 'products.id', '=', 'service_slots.product_id')
            ->join('destinations', 'destinations.id', '=', 'products.destination_id')
            ->where('bookings.user_id', $userId)
            ->select(
                'bookings.*', 'service_slots.start_at', 'products.name as product_name',
                'destinations.name as destination_name', 'destinations.name_en as destination_name_en',
                'destinations.timezone as destination_timezone', 'destinations.slug as destination_slug',
            );
    }
}
