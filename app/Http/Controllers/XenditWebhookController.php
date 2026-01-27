<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class XenditWebhookController extends Controller
{
    public function handle(Request $request)
    {
        // 1) Verifikasi callback token
        $incomingToken = $request->header('X-CALLBACK-TOKEN');
        $expectedToken = config('xendit.webhook_token');

        if (!$expectedToken || $incomingToken !== $expectedToken) {
            Log::warning('[XENDIT WEBHOOK] invalid callback token', [
                'incoming' => $incomingToken,
            ]);
            return response()->json(['message' => 'Invalid callback token'], 401);
        }

        $payload = $request->all();

        // 2) Payments API webhook shape: { event, data: {...} }
        $event = $payload['event'] ?? null;
        $data  = $payload['data'] ?? null;

        if (!$event || !is_array($data)) {
            Log::info('[XENDIT WEBHOOK] unhandled payload shape', [
                'keys' => array_keys($payload),
            ]);
            return response()->json(['ok' => true], 200);
        }

        $prId        = $data['payment_request_id'] ?? ($data['id'] ?? null);
        $referenceId = $data['reference_id'] ?? null;
        $status      = strtoupper((string) ($data['status'] ?? ''));

        Log::info('[XENDIT WEBHOOK] received', [
            'event' => $event,
            'payment_request_id' => $prId,
            'reference_id' => $referenceId,
            'status' => $status,
        ]);

        // 3) Cari order: by PR ID -> fallback by reference_id
        $order = null;

        if ($prId) {
            $order = Order::where('xendit_payment_request_id', $prId)
                ->orWhere('payment_number', $prId) // fallback kompatibel kolom lama
                ->first();
        }

        if (!$order && $referenceId) {
            $order = Order::where('xendit_reference_id', $referenceId)
                ->orWhere('external_id', $referenceId) // fallback kompatibel kolom lama
                ->first();
        }

        if (!$order) {
            // jangan bikin webhook retry terus
            Log::warning('[XENDIT WEBHOOK] order not found', [
                'payment_request_id' => $prId,
                'reference_id' => $referenceId,
            ]);
            return response()->json(['ok' => true, 'message' => 'Order not found'], 200);
        }

        // simpan status terbaru
        $order->update([
            'xendit_payment_request_status' => $status ?: $order->xendit_payment_request_status,
        ]);

        // 4) Map event -> status order (QRIS: payment.capture = paid)
        if ($event === 'payment.capture' || in_array($status, ['SUCCEEDED', 'COMPLETED', 'PAID'], true)) {
            $order->update([
                'status' => 'success',
                'payment_status' => 'paid',
                'paid_at' => now(),
            ]);

            return response()->json(['ok' => true], 200);
        }

        if (in_array($event, ['payment.failure', 'payment.expired', 'payment.canceled'], true)
            || in_array($status, ['FAILED', 'EXPIRED', 'CANCELED'], true)) {

            $order->update([
                'status' => 'failed',
                'payment_status' => 'failed',
            ]);

            return response()->json(['ok' => true], 200);
        }

        // event lain: tetap 200
        return response()->json(['ok' => true], 200);
    }
}
