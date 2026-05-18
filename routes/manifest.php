<?php
header('Content-Type: application/json; charset=UTF-8');
$name = 'THE STATUS RESIDENCY';
echo json_encode([
    'name' => $name . ' - Greater Mohali',
    'short_name' => 'Status Residency',
    'start_url' => app_url('/'),
    'display' => 'standalone',
    'background_color' => '#061729',
    'theme_color' => '#00e5ff',
    'orientation' => 'portrait-primary',
    'icons' => [
        ['src' => asset('img/jai-maa-logo.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any maskable'],
    ],
], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
