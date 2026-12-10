<?php

$sandbox = in_array(env('APP_ENV', 'production'), ['local', 'testing'], true);

return [
    'reservation_simulation' => (bool) env('TOURISM_RESERVATION_SIMULATION', $sandbox),
    'map_tiles_url' => env('TOURISM_MAP_TILES_URL', $sandbox ? 'https://tile.openstreetmap.org/{z}/{x}/{y}.png' : null),
    'map_attribution_text' => env('TOURISM_MAP_ATTRIBUTION_TEXT', 'OpenStreetMap contributors'),
    'map_attribution_url' => env('TOURISM_MAP_ATTRIBUTION_URL', 'https://www.openstreetmap.org/copyright'),
];
