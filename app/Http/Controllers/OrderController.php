<?php

namespace App\Http\Controllers;

use App\Models\Cake;
use App\Models\Order;
use App\Services\XenditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'cake_id' => 'required|exists:cakes,id',
            'quantity' => 'required|integer|min:1',
        ]);

        $cake = Cake::findOrFail($request->cake_id);
        $totalPrice = $cake->price * $request->quantity;

        if ($cake->stock < $request->quantity) {
            return back()->with('error', 'Stok tidak mencukupi!');
        }

        $order = Order::create([
            'user_id' => auth()->id(),
            'cake_id' => $request->cake_id,
            'quantity' => $request->quantity,
            'total_price' => $totalPrice,
            'status' => 'pending',
            'payment_number' => null,
            'payment_channel' => null,
            'checkout_url' => null,
            'external_id' => null,
        ]);

        $cake->decrement('stock', $request->quantity);

        return redirect()->route('dashboard')->with([
            'success' => 'Pesanan berhasil dibuat!',
            'order_id' => $order->id
        ]);
    }

    public function getPendingOrders(Request $request)
    {
        $orders = Order::where('user_id', auth()->id())
            ->where('status', 'pending')
            ->with('cake')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return response()->json([
            'orders' => $orders->map(fn ($order) => [
                'id' => $order->id,
                'cake_name' => $order->cake->name,
                'quantity' => $order->quantity,
                'total_price' => $order->total_price,
                'status' => $order->status,
                'created_at' => $order->created_at->format('Y-m-d H:i'),
            ])
        ]);
    }

    /**
     * POST /api/payment/process
     */
    public function processPayment(Request $request, XenditService $xendit)
    {
        $requestId = uniqid('pay_', true);
        Log::info("[$requestId] payment/process start", ['req' => $request->all()]);

        $request->validate([
            'order_id' => 'required|exists:orders,id',
            'payment_method' => 'required|in:QRIS',
        ]);

        $order = Order::with('cake')->findOrFail($request->order_id);

        if ($order->user_id !== auth()->id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        if ($order->status === 'success') {
            return response()->json(['error' => 'Order sudah dibayar'], 400);
        }

        // 1) Reuse (kalau PR sudah ada)
        if (!empty($order->xendit_payment_request_id)) {
            try {
                $pr = $xendit->getPaymentRequest($order->xendit_payment_request_id);

                $actions  = $pr['actions'] ?? [];
                $qrUrl    = $this->extractFirstUrl($actions);
                $qrString = $this->extractQrisString($actions);
                $qrAssets = $this->buildQrAssets($qrString);

                $order->update([
                    'xendit_payment_request_status' => $pr['status'] ?? $order->xendit_payment_request_status,
                    'xendit_actions' => $actions,
                    'xendit_raw' => $pr,
                    'checkout_url' => $qrUrl ?: $order->checkout_url,
                ]);

                $status = strtoupper((string)($pr['status'] ?? ''));
                if (in_array($status, ['SUCCEEDED', 'COMPLETED', 'PAID'], true)) {
                    $order->update([
                        'status' => 'success',
                        'payment_status' => 'paid',
                        'paid_at' => now(),
                    ]);
                }

                return response()->json([
                    'success' => true,
                    'message' => 'QRIS sudah tersedia. Silakan scan untuk membayar.',
                    'payment_request_id' => $order->xendit_payment_request_id,
                    'qr_url' => $qrUrl,
                    'qr_string' => $qrString,
                    'qr_svg' => $qrAssets['qr_svg'],
                    'qr_svg_base64' => $qrAssets['qr_svg_base64'],
                    'actions' => $actions,
                ]);

            } catch (\Throwable $e) {
                Log::warning("[$requestId] reuse failed, will create new", [
                    'err' => $e->getMessage()
                ]);
            }
        }

        // 2) Create baru Payment Request v3
        $referenceId = $order->xendit_reference_id ?: ('ORDER-' . $order->id . '-' . now()->format('YmdHis'));
        $amount = (int) $order->total_price;

        $payload = [
            'reference_id' => $referenceId,
            'type' => 'PAY',
            'country' => 'ID',
            'currency' => 'IDR',
            'request_amount' => $amount,
            'capture_method' => 'AUTOMATIC',
            'channel_code' => 'QRIS',
            'channel_properties' => (object) [
                'expires_at' => now()->addHours(2)->toIso8601String(),
            ],
            'description' => 'Pembelian Kue: ' . ($order->cake->name ?? 'Bakery Order'),
            'metadata' => [
                'order_id' => (string) $order->id,
                'user_id' => (string) $order->user_id,
            ],
        ];

        $idempotencyKey = 'qris_order_' . $order->id;

        $pr = $xendit->createPaymentRequest($payload, $idempotencyKey);

        $prId = $pr['payment_request_id'] ?? ($pr['id'] ?? null);
        if (!$prId) {
            return response()->json(['error' => 'Xendit response tidak punya payment_request_id'], 500);
        }

        $actions  = $pr['actions'] ?? [];
        $qrUrl    = $this->extractFirstUrl($actions);
        $qrString = $this->extractQrisString($actions);
        $qrAssets = $this->buildQrAssets($qrString);

        $order->update([
            'xendit_reference_id' => $referenceId,
            'xendit_payment_request_id' => $prId,
            'xendit_channel_code' => 'QRIS',
            'xendit_payment_request_status' => $pr['status'] ?? null,
            'xendit_actions' => $actions,
            'xendit_raw' => $pr,

            // kompatibel kolom lama (kalau ada)
            'external_id' => $referenceId,
            'payment_number' => $prId,
            'payment_channel' => 'QRIS',
            'checkout_url' => $qrUrl,

            'status' => 'pending',
            'payment_status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'QRIS berhasil dibuat. Silakan scan QR untuk membayar.',
            'payment_request_id' => $prId,
            'qr_url' => $qrUrl,
            'qr_string' => $qrString,
            'qr_svg' => $qrAssets['qr_svg'],
            'qr_svg_base64' => $qrAssets['qr_svg_base64'],
            'actions' => $actions,
        ]);
    }

    /**
     * GET /api/payment/status?order_id=...
     */
    public function paymentStatus(Request $request, XenditService $xendit)
    {
        $request->validate([
            'order_id' => 'required|exists:orders,id',
        ]);

        $order = Order::findOrFail($request->order_id);

        if ($order->user_id !== auth()->id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        if (!$order->xendit_payment_request_id) {
            return response()->json(['status' => $order->status, 'message' => 'Belum ada payment request'], 200);
        }

        $pr = $xendit->getPaymentRequest($order->xendit_payment_request_id);
        $status = strtoupper((string) ($pr['status'] ?? ''));

        $order->update([
            'xendit_payment_request_status' => $status ?: $order->xendit_payment_request_status,
            'xendit_actions' => $pr['actions'] ?? $order->xendit_actions,
            'xendit_raw' => $pr,
        ]);

        if (in_array($status, ['SUCCEEDED', 'COMPLETED', 'PAID'], true)) {
            $order->update([
                'status' => 'success',
                'payment_status' => 'paid',
                'paid_at' => now(),
            ]);
        }

        return response()->json([
            'order_status' => $order->status,
            'xendit_status' => $status,
            'payment_request_id' => $order->xendit_payment_request_id,
        ], 200);
    }

    private function extractFirstUrl($actions): ?string
    {
        if (!is_array($actions)) return null;

        foreach ($actions as $a) {
            if (is_array($a) && !empty($a['url'])) {
                return (string) $a['url'];
            }
            if (is_array($a) && !empty($a['value']) && is_string($a['value']) && str_starts_with($a['value'], 'http')) {
                return (string) $a['value'];
            }
        }

        return null;
    }

    private function extractQrisString(array $actions): ?string
    {
        foreach ($actions as $a) {
            $descriptor = strtoupper((string)($a['descriptor'] ?? ''));
            if ($descriptor === 'QR_STRING' && !empty($a['value'])) {
                return (string) $a['value'];
            }
        }
        return null;
    }

    private function buildQrAssets(?string $qrString): array
    {
        if (!$qrString) {
            return ['qr_svg' => null, 'qr_svg_base64' => null];
        }

        try {
            $svg = (string) QrCode::format('svg')->size(260)->generate($qrString);
            $svg = preg_replace('/<\?xml.*?\?>/m', '', $svg) ?: $svg;

            return [
                'qr_svg' => $svg,
                'qr_svg_base64' => base64_encode($svg),
            ];
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('QR generation failed', [
                'error' => $e->getMessage(),
                'qr_string' => $qrString,
            ]);

            return ['qr_svg' => null, 'qr_svg_base64' => null];
        }
    }
}
