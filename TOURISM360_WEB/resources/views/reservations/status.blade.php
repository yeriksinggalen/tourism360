{{ match ($status) {
    'pending' => __('Pending payment simulation'),
    'confirmed' => __('Confirmed'),
    'cancelled' => __('Cancelled'),
    'completed' => __('Completed'),
    'expired' => __('Reservation window ended'),
    default => __('Unknown status'),
} }}
