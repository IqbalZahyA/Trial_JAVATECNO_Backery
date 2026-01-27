<?php

use App\Http\Controllers\XenditWebhookController;
use Illuminate\Support\Facades\Route;


Route::post('xendit/callback', [XenditWebhookController::class, 'handle']);

Route::post('xendit/ping', function () {
    return response()->json(['ok' => true], 200);
});
