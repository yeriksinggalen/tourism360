<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VisitorFeedbackController extends Controller
{
    public function complaint(Request $request, Destination $destination): RedirectResponse
    {
        abort_unless($destination->status === 'published', 404);
        $data = $request->validate(['description' => ['required', 'string', 'max:2000']]);

        DB::table('complaints')->insert([
            'user_id' => $request->user()->id,
            'destination_id' => $destination->id,
            'description' => $data['description'],
            'status' => 'open',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return to_route('destinations.show', $destination)->with('destination_feedback', 'Masukan dikirim ke pengelola destinasi.');
    }

    public function review(Request $request, int $booking): RedirectResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $booking, $data): void {
            $reservation = DB::table('bookings')->where('id', $booking)
                ->where('user_id', $request->user()->id)->where('status', 'completed')->lockForUpdate()->first(['id']);
            abort_if($reservation === null, 404);

            DB::table('reviews')->updateOrInsert(['booking_id' => $booking], function (bool $exists) use ($data): array {
                return ['rating' => $data['rating'], 'comment' => $data['comment'] ?? null, 'updated_at' => now()]
                    + ($exists ? [] : ['created_at' => now()]);
            });
        });

        return to_route('reservations.show', $booking)->with('reservation_message', 'Ulasan Anda disimpan.');
    }
}
