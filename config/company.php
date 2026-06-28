<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Company / brand name
    |--------------------------------------------------------------------------
    |
    | Shown on traceability certificates and forward-trace reports. Set
    | COMPANY_NAME in your .env for a real deployment; it falls back to a
    | generic value so the public source carries no client name.
    |
    */
    'name' => env('COMPANY_NAME', 'Tracer'),
];
