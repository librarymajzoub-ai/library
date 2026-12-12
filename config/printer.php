<?php

return [
    'receipt' => [
        'enabled' => env('RECEIPT_PRINTER_ENABLED', true),
        'default' => env('RECEIPT_PRINTER_DEFAULT', 'xp'),
        'host' => env('RECEIPT_PRINTER_HOST', '192.168.1.19'),
        'port' => (int) env('RECEIPT_PRINTER_PORT', 9100),
        'timeout' => (float) env('RECEIPT_PRINTER_TIMEOUT', 3.0),
        'name' => env('RECEIPT_PRINTER_NAME', 'Gainscha GA-200I'),
        'paper_width' => (int) env('RECEIPT_PRINTER_PAPER_WIDTH', 48),
        'devices' => [
            'xp' => [
                'enabled' => env('RECEIPT_PRINTER_XP_ENABLED', true),
                'label' => env('RECEIPT_PRINTER_XP_LABEL', 'XP'),
                'transport' => env('RECEIPT_PRINTER_XP_TRANSPORT', 'windows_raw'),
                'windows_name' => env('RECEIPT_PRINTER_XP_WINDOWS_NAME', 'XP-80C (copy 1)'),
                'paper_width' => (int) env('RECEIPT_PRINTER_XP_PAPER_WIDTH', 48),
            ],
            'e200' => [
                'enabled' => env('RECEIPT_PRINTER_E200_ENABLED', true),
                'label' => env('RECEIPT_PRINTER_E200_LABEL', 'E200'),
                'transport' => env('RECEIPT_PRINTER_E200_TRANSPORT', 'windows_raw'),
                'windows_name' => env('RECEIPT_PRINTER_E200_WINDOWS_NAME', 'GA-E200 Series'),
                'paper_width' => (int) env('RECEIPT_PRINTER_E200_PAPER_WIDTH', 48),
            ],
        ],
    ],
];
