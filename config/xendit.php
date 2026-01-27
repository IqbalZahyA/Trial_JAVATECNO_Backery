<?php

return [
  'secret_key' => env('XENDIT_SECRET_KEY'),
  'webhook_token' => env('XENDIT_WEBHOOK_TOKEN'),
    // Payments API
  'api_version'  => env('XENDIT_API_VERSION', '2024-11-11'),
  'base_url'     => env('XENDIT_BASE_URL', 'https://api.xendit.co'),

  'success_url'  => env('XENDIT_SUCCESS_URL'),
  'failure_url'  => env('XENDIT_FAILURE_URL'),
];
