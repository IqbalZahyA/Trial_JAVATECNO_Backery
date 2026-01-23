<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Cake;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Xendit\Configuration;
use Xendit\Invoice\InvoiceApi;
use Xendit\Invoice\CreateInvoiceRequest;
use Xendit\PaymentRequest\PaymentRequestApi;
use Xendit\PaymentRequest\PaymentRequestParameters;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        // 1. Validasi Input
        $request->validate([
            'cake_id' => 'required|exists:cakes,id',
            'quantity' => 'required|integer|min:1',
        ]);

        $cake = Cake::findOrFail($request->cake_id);
        $totalPrice = $cake->price * $request->quantity;

        // 2. Cek Stok
        if ($cake->stock < $request->quantity) {
            return back()->with('error', 'Stok tidak mencukupi!');
        }

        // 3. Buat order tanpa invoice terlebih dahulu
        $order = Order::create([
            'user_id' => auth()->id(),
            'cake_id' => $request->cake_id,
            'quantity' => $request->quantity,
            'total_price' => $totalPrice,
            'status' => 'pending',
            'payment_number' => 'Pending',
            'payment_channel' => '',
        ]);

        // 4. Kurangi stok
        $cake->decrement('stock', $request->quantity);

        // 5. Redirect ke dashboard dengan info untuk membuka payment modal
        return redirect()->route('dashboard')->with(['success' => 'Pesanan berhasil dibuat!', 'order_id' => $order->id]);
    }

    // NEW: API Endpoint untuk membuat payment invoice
    public function createPayment(Request $request)
    {
        $request->validate([
            'order_id' => 'required|exists:orders,id',
            'payment_method' => 'required|in:DANA,BNI,PERMATA,BRI,BCA,OVO,LINKAJA', // method yang tersedia
        ]);

        $order = Order::findOrFail($request->order_id);

        // Cek apakah order milik user yang login
        if ($order->user_id !== auth()->id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Cek jika sudah dibayar
        if ($order->status === 'success') {
            return response()->json(['error' => 'Order sudah dibayar'], 400);
        }

        try {
            // Konfigurasi Xendit
            Configuration::setXenditKey(env('XENDIT_SECRET_KEY'));
            $apiInstance = new InvoiceApi();

            // ID unik untuk Xendit
            $externalId = 'order-' . $order->id . '-' . time();

            $create_invoice_request = new CreateInvoiceRequest([
                'external_id' => $externalId,
                'amount' => (float) $order->total_price,
                'payer_email' => Auth::user()->email,
                'description' => 'Pembelian Kue: ' . $order->cake->name,
                'invoice_duration' => 3600, // 1 jam
                'success_redirect_url' => route('dashboard'),
                'failure_redirect_url' => route('dashboard'),
                'currency' => 'IDR',
            ]);

            // Buat invoice
            $result = $apiInstance->createInvoice($create_invoice_request);

            // Update order dengan invoice URL dan external_id
            $order->update([
                'checkout_url' => $result['invoice_url'],
                'payment_channel' => $request->payment_method,
                'external_id' => $externalId,
            ]);

            return response()->json([
                'success' => true,
                'invoice_url' => $result['invoice_url'],
                'invoice_id' => $result['id'],
                'amount' => $result['amount'],
                'order_id' => $order->id,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Gagal membuat invoice: ' . $e->getMessage()
            ], 500);
        }
    }

    // NEW: GET pending orders untuk ditampilkan di modal
    public function getPendingOrders(Request $request)
    {
        $orders = Order::where('user_id', auth()->id())
                       ->where('status', 'pending')
                       ->with('cake')
                       ->orderBy('created_at', 'desc')
                       ->limit(10)
                       ->get();

        return response()->json([
            'orders' => $orders->map(fn($order) => [
                'id' => $order->id,
                'cake_name' => $order->cake->name,
                'quantity' => $order->quantity,
                'total_price' => $order->total_price,
                'status' => $order->status,
                'created_at' => $order->created_at->format('Y-m-d H:i'),
            ])
        ]);
    }

    // NEW: Process direct payment ke Xendit
    public function processPayment(Request $request)
    {
        $requestId = uniqid('payment_', true);
        \Log::info("[$requestId] === PAYMENT PROCESS START ===");
        \Log::info("[$requestId] Request: " . json_encode($request->all()));
        
        $request->validate([
            'order_id' => 'required|exists:orders,id',
            'payment_method' => 'required|in:DANA,BCA,BNI,BRI',
        ]);

        $order = Order::findOrFail($request->order_id);
        \Log::info("[$requestId] Order ID: {$order->id}, Amount: {$order->total_price}, User: " . auth()->id());

        // Cek user ownership
        if ($order->user_id !== auth()->id()) {
            \Log::warning("[$requestId] Unauthorized access attempt");
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Cek status order
        if ($order->status === 'success') {
            \Log::warning("[$requestId] Order already paid");
            return response()->json(['error' => 'Order sudah dibayar'], 400);
        }

        try {
            \Log::info("[$requestId] Setting Xendit API key...");
            $apiKey = env('XENDIT_SECRET_KEY');
            \Log::info("[$requestId] API Key exists: " . (empty($apiKey) ? 'NO' : 'YES'));
            \Log::info("[$requestId] API Key type: " . (strpos($apiKey, 'xnd_development') ? 'DEVELOPMENT' : 'PRODUCTION'));
            
            Configuration::setXenditKey($apiKey);

            $paymentMethod = $request->payment_method;
            $amount = (float) $order->total_price;
            $externalId = 'order-' . $order->id . '-' . time();
            
            \Log::info("[$requestId] Payment: method=$paymentMethod, amount=$amount, externalId=$externalId");

            // Buat payment berdasarkan metode
            switch ($paymentMethod) {
                case 'DANA':
                    \Log::info("[$requestId] Calling processDanaPayment...");
                    $response = $this->processDanaPayment($order, $amount, $externalId, $request);
                    break;
                case 'BCA':
                case 'BNI':
                case 'BRI':
                    \Log::info("[$requestId] Calling processBankTransfer...");
                    $response = $this->processBankTransfer($order, $amount, $externalId, $paymentMethod, $request);
                    break;
                default:
                    \Log::error("[$requestId] Invalid payment method: $paymentMethod");
                    return response()->json(['error' => 'Metode pembayaran tidak didukung'], 400);
            }

            \Log::info("[$requestId] Handler response: " . json_encode($response));

            if ($response) {
                \Log::info("[$requestId] Updating order...");
                // Update order
                $order->update([
                    'payment_channel' => $paymentMethod,
                    'external_id' => $externalId,
                    'payment_number' => $response['payment_number'] ?? 'Processed',
                    'checkout_url' => $response['invoice_url'] ?? null,
                    'status' => 'success',
                ]);
                
                \Log::info("[$requestId] === SUCCESS === Order updated. Request ID: " . ($response['request_id'] ?? $response['invoice_id'] ?? 'N/A'));

                return response()->json([
                    'success' => true,
                    'message' => $response['message'] ?? 'Pembayaran berhasil diproses',
                    'invoice_id' => $response['invoice_id'] ?? '',
                    'invoice_url' => $response['invoice_url'] ?? '',
                    'order_id' => $order->id,
                    'request_id' => $response['request_id'] ?? '',
                ]);
            }
            
            \Log::error("[$requestId] No response from payment handler");
            return response()->json(['error' => 'Gagal memproses pembayaran'], 500);

        } catch (\Exception $e) {
            \Log::error("[$requestId] === EXCEPTION ===");
            \Log::error("[$requestId] Message: " . $e->getMessage());
            \Log::error("[$requestId] File: " . $e->getFile() . ":" . $e->getLine());
            \Log::error("[$requestId] Trace: " . $e->getTraceAsString());
            
            return response()->json([
                'error' => 'Gagal memproses pembayaran: ' . $e->getMessage()
            ], 500);
        }
    }

    private function processDanaPayment($order, $amount, $externalId, $request)
    {
        $danaAccount = $request->input('dana_account');
        $danaPin = $request->input('dana_pin');
        
        \Log::info("[Dana] Input: account=$danaAccount, pin_length=" . strlen($danaPin ?? ''));

        // Validasi input
        if (empty($danaAccount) || empty($danaPin)) {
            \Log::error("[Dana] Validation failed: account or pin empty");
            throw new \Exception('Dana account dan PIN harus diisi');
        }

        if (strlen($danaPin) < 4) {
            \Log::error("[Dana] PIN too short: " . strlen($danaPin));
            throw new \Exception('PIN harus minimal 4 digit');
        }

        try {
            \Log::info("[Dana] Creating Payment Request with Payment Request API v2...");
            // Gunakan Xendit Payment Request API v2 (lebih modern & reliable)
            $apiInstance = new PaymentRequestApi();
            
            $params = new PaymentRequestParameters([
                'reference_id' => $externalId,
                'currency' => 'IDR',
                'amount' => (int) $amount,
                'customer' => [
                    'email' => Auth::user()->email,
                    'given_names' => Auth::user()->name,
                ],
                'payment_method' => [
                    'type' => 'EWALLET',
                    'ewallet' => [
                        'channel_code' => 'OVO', // OVO = Dana
                        'channel_properties' => [
                            'success_redirect_url' => route('dashboard'),
                            'failure_redirect_url' => route('dashboard'),
                        ],
                    ],
                ],
                'items' => [
                    [
                        'reference_id' => 'item-' . $order->id,
                        'name' => $order->cake->name,
                        'quantity' => $order->quantity,
                        'price' => (int) $order->cake->price,
                    ],
                ],
                'metadata' => [
                    'order_id' => $order->id,
                    'payment_method' => 'DANA',
                ],
            ]);

            \Log::info("[Dana] Calling Xendit Payment Request API...");
            $result = $apiInstance->createPaymentRequest($params);
            
            \Log::info("[Dana] SUCCESS! Request ID: " . $result['id'] . ", Status: " . $result['status']);

            return [
                'success' => true,
                'message' => 'Dana payment request dibuat. Request ID: ' . ($result['id'] ?? ''),
                'payment_number' => $danaAccount,
                'request_id' => $result['id'] ?? '',
                'invoice_url' => '', // Payment Request API tidak punya invoice_url
            ];

        } catch (\Exception $e) {
            throw new \Exception('Dana payment error: ' . $e->getMessage());
        }
    }

    private function processBankTransfer($order, $amount, $externalId, $bank, $request)
    {
        $bankAccount = $request->input('bank_account');
        $accountHolder = $request->input('account_holder');

        // Validasi input
        if (empty($bankAccount) || empty($accountHolder)) {
            throw new \Exception('Nomor rekening dan nama pemilik harus diisi');
        }

        // Validate account format
        if (!is_numeric($bankAccount) || strlen($bankAccount) < 8) {
            throw new \Exception('Nomor rekening tidak valid (minimal 8 digit)');
        }

        if (strlen($accountHolder) < 3) {
            throw new \Exception('Nama pemilik terlalu pendek');
        }

        try {
            // Gunakan Xendit Payment Request API v2 (lebih modern & reliable)
            $apiInstance = new PaymentRequestApi();
            
            // Map bank ke channel code
            $channelMap = [
                'BCA' => 'BCA',
                'BNI' => 'BNI',
                'BRI' => 'BRI',
            ];

            $params = new PaymentRequestParameters([
                'reference_id' => $externalId,
                'currency' => 'IDR',
                'amount' => (int) $amount,
                'customer' => [
                    'email' => Auth::user()->email,
                    'given_names' => $accountHolder,
                ],
                'payment_method' => [
                    'type' => 'DIRECT_DEBIT',
                    'direct_debit' => [
                        'channel_code' => $channelMap[$bank] ?? 'BCA',
                        'channel_properties' => [
                            'success_redirect_url' => route('dashboard'),
                            'failure_redirect_url' => route('dashboard'),
                        ],
                    ],
                ],
                'items' => [
                    [
                        'reference_id' => 'item-' . $order->id,
                        'name' => $order->cake->name,
                        'quantity' => $order->quantity,
                        'price' => (int) $order->cake->price,
                    ],
                ],
                'metadata' => [
                    'order_id' => $order->id,
                    'payment_method' => $bank,
                    'account_number' => $bankAccount,
                ],
            ]);

            $result = $apiInstance->createPaymentRequest($params);

            return [
                'success' => true,
                'message' => "{$bank} payment request dibuat. Request ID: " . ($result['id'] ?? ''),
                'payment_number' => $bankAccount,
                'request_id' => $result['id'] ?? '',
                'invoice_url' => '',
            ];

        } catch (\Exception $e) {
            throw new \Exception('Bank transfer error: ' . $e->getMessage());
        }
    }

    // --- CALLBACK DARI XENDIT ---
    public function callback(Request $request)
    {
        $data = $request->all();
        
        // Cari order berdasarkan external_id yang dikirim Xendit
        $externalId = $data['external_id'] ?? null;
        
        if ($externalId) {
            $order = Order::where('external_id', $externalId)
                          ->where('status', 'pending')
                          ->first();
            
            if ($order) {
                $status = strtoupper($data['status'] ?? '');
                // Update status jika pembayaran berhasil
                if (in_array($status, ['PAID', 'SETTLED', 'COMPLETED'])) {
                    $order->update([
                        'status' => 'success',
                        'payment_number' => $data['payment_method'] ?? 'Xendit',
                    ]);
                }
            }
        }

        return response()->json(['message' => 'Callback received']);
    }
}