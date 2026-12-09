<?php

// The key pair that encrypts PII in the Central DB (A-19). Must match Mobility X's
// CENTRAL_ENCRYPTION_KEY / CENTRAL_ENCRYPTION_IV, or Mobility X cannot read what this site writes.
return [
    'crypto' => [
        'shared' => [
            'key' => env('CENTRAL_ENCRYPTION_KEY'),
            'iv' => env('CENTRAL_ENCRYPTION_IV'),
        ],
    ],
];
