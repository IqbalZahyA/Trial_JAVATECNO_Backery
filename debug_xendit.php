<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';

echo "APP_ENV: " . env('APP_ENV') . "\n";
echo "XENDIT_SECRET_KEY from env: " . env('XENDIT_SECRET_KEY') . "\n";
echo "xendit.secret_key from config: " . config('xendit.secret_key') . "\n";
echo "xendit.api_version from config: " . config('xendit.api_version') . "\n";
echo "xendit.base_url from config: " . config('xendit.base_url') . "\n";
echo "Full xendit config: " . json_encode(config('xendit')) . "\n";
