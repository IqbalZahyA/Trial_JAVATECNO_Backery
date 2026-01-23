<?php

// Test Payment Request API v2 (lebih baru dari Invoice API)
require 'vendor/autoload.php';
$dotenv = \Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

use Xendit\Configuration;
use Xendit\PaymentRequest\PaymentRequestApi;
use Xendit\PaymentRequest\PaymentRequestParameters;

try {
    echo "=== XENDIT PAYMENT REQUEST API v2 TEST ===\n\n";
    
    // Set API key
    Configuration::setXenditKey($_ENV['XENDIT_SECRET_KEY']);
    
    echo "✓ API Key configured (v2 API - Lebih baru)\n";
    echo "  Key type: " . (strpos($_ENV['XENDIT_SECRET_KEY'], 'xnd_development') !== false ? 'DEVELOPMENT' : 'PRODUCTION') . "\n\n";
    
    // Test 1: DANA Payment Request
    echo "TEST 1: DANA Payment Request\n";
    echo "--------------------------------\n";
    
    $apiInstance = new PaymentRequestApi();
    $refId1 = 'test-dana-' . time();
    
    $params1 = new PaymentRequestParameters([
        'reference_id' => $refId1,
        'currency' => 'IDR',
        'amount' => 50000,
        'customer' => [
            'email' => 'testuser@example.com',
            'given_names' => 'Test User',
        ],
        'payment_method' => [
            'type' => 'EWALLET',
            'ewallet' => [
                'channel_code' => 'OVO',
                'channel_properties' => [
                    'success_redirect_url' => 'http://localhost:8000/dashboard',
                    'failure_redirect_url' => 'http://localhost:8000/dashboard',
                ],
            ],
        ],
        'items' => [
            [
                'reference_id' => 'item-1',
                'name' => 'Test Cake',
                'quantity' => 1,
                'price' => 50000,
            ],
        ],
        'metadata' => [
            'order_id' => 1,
            'method' => 'DANA',
        ],
    ]);
    
    echo "Creating DANA payment request...\n";
    $result1 = $apiInstance->createPaymentRequest($params1);
    
    echo "✅ DANA Payment Request Created!\n";
    echo "   Request ID: " . $result1['id'] . "\n";
    echo "   Reference ID: " . $result1['reference_id'] . "\n";
    echo "   Amount: Rp " . number_format($result1['amount']) . "\n";
    echo "   Status: " . $result1['status'] . "\n";
    echo "   Method: " . ($result1['payment_method']['type'] ?? 'N/A') . "\n\n";
    
    // Test 2: BCA Bank Transfer
    echo "TEST 2: BCA Bank Transfer Request\n";
    echo "----------------------------------\n";
    
    $refId2 = 'test-bca-' . time();
    
    $params2 = new PaymentRequestParameters([
        'reference_id' => $refId2,
        'currency' => 'IDR',
        'amount' => 100000,
        'customer' => [
            'email' => 'testuser@example.com',
            'given_names' => 'Budi Santoso',
        ],
        'payment_method' => [
            'type' => 'DIRECT_DEBIT',
            'direct_debit' => [
                'channel_code' => 'BCA',
                'channel_properties' => [
                    'success_redirect_url' => 'http://localhost:8000/dashboard',
                    'failure_redirect_url' => 'http://localhost:8000/dashboard',
                ],
            ],
        ],
        'items' => [
            [
                'reference_id' => 'item-2',
                'name' => 'Premium Cake',
                'quantity' => 1,
                'price' => 100000,
            ],
        ],
        'metadata' => [
            'order_id' => 2,
            'method' => 'BCA',
        ],
    ]);
    
    echo "Creating BCA payment request...\n";
    $result2 = $apiInstance->createPaymentRequest($params2);
    
    echo "✅ BCA Payment Request Created!\n";
    echo "   Request ID: " . $result2['id'] . "\n";
    echo "   Reference ID: " . $result2['reference_id'] . "\n";
    echo "   Amount: Rp " . number_format($result2['amount']) . "\n";
    echo "   Status: " . $result2['status'] . "\n";
    echo "   Method: " . ($result2['payment_method']['type'] ?? 'N/A') . "\n\n";
    
    // Instructions
    echo "✓ NEXT STEPS:\n";
    echo "1. Open Xendit Dashboard: https://dashboard-staging.xendit.co\n";
    echo "2. Go to: Payment Requests menu (atau Invoices)\n";
    echo "3. Search by Reference ID:\n";
    echo "   - DANA: $refId1\n";
    echo "   - BCA: $refId2\n";
    echo "4. Payment requests harus muncul dengan status PENDING\n\n";
    
    echo "=== SUCCESS ===\n";
    
} catch (\Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
    if (method_exists($e, 'getResponseBody')) {
        echo "Response: " . $e->getResponseBody() . "\n";
    }
}
