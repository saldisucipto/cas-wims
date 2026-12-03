<?php

return [
    'disk' => env('PAYROLL_SLIP_DISK', 'local'),

    'directory' => env('PAYROLL_SLIP_DIRECTORY', 'payroll-slips'),

    'max_file_size_kb' => (int) env('PAYROLL_SLIP_MAX_KB', 10240),

    'send_delay_seconds' => (int) env('PAYROLL_EMAIL_DELAY_SECONDS', 2),

    'company_name' => env('PAYROLL_COMPANY_NAME', 'PT. Cipta Aneka Servis'),

    'sender_name' => env('PAYROLL_EMAIL_SENDER_NAME', 'Warehouse Management'),

    'reply_to_address' => env('PAYROLL_EMAIL_REPLY_TO'),

    'from_address' => env('PAYROLL_EMAIL_FROM', env('MAIL_FROM_ADDRESS', 'hello@example.com')),

    'from_name' => env('PAYROLL_EMAIL_FROM_NAME', env('MAIL_FROM_NAME', 'WIMS')),
];
