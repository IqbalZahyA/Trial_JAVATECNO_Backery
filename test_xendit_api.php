<?php

// Quick test untuk Xendit Invoice API
require 'vendor/autoload.php';

use Xendit\Configuration;
use Xendit\Invoice\InvoiceApi;
use Xendit\Invoice\CreateInvoiceRequest;

try {
    // Set API key
    Configuration::setXenditKey(env('XENDIT_SECRET_KEY', 'xnd_development_0ib99ZjshSTmIdZ31L41rLkGxbztbo27fUKrckiGNkviXeyv0w1kXNnIxMbtjp'));
    
    echo "✓ Xendit API Key configured\n";
    echo "  Key: " . substr(env('XENDIT_SECRET_KEY'), 0, 30) . "...\n\n";
    
    // Test Invoice API untuk Dana
    echo "Testing Invoice API for Dana...\n";
    $apiInstance = new InvoiceApi();
    
    $create_invoice_request = new CreateInvoiceRequest([
        'external_id' => 'test-invoice-' . time(),
        'amount' => 50000,
        'payer_email' => 'test@example.com',
        'description' => 'Test Dana Payment',
        'invoice_duration' => 3600,
        'success_redirect_url' => 'http://localhost:8000/dashboard',
        'failure_redirect_url' => 'http://localhost:8000/dashboard',
        'currency' => 'IDR',
        'payment_methods' => ['DANA'],
    ]);

    $result = $apiInstance->createInvoice($create_invoice_request);
    
    echo "✓ Dana Invoice Created!\n";
    echo "  Invoice ID: " . $result['id'] . "\n";
    echo "  External ID: " . $result['external_id'] . "\n";
    echo "  Amount: Rp " . number_format($result['amount']) . "\n";
    echo "  Invoice URL: " . substr($result['invoice_url'], 0, 50) . "...\n";
    echo "  Status: " . $result['status'] . "\n\n";

    // Test Invoice API untuk Bank Transfer
    echo "Testing Invoice API for BCA Transfer...\n";
    
    $create_invoice_request2 = new CreateInvoiceRequest([
        'external_id' => 'test-invoice-bca-' . time(),
        'amount' => 100000,
        'payer_email' => 'test@example.com',
        'description' => 'Test BCA Payment',
        'invoice_duration' => 3600,
        'success_redirect_url' => 'http://localhost:8000/dashboard',
        'failure_redirect_url' => 'http://localhost:8000/dashboard',
        'currency' => 'IDR',
        'payment_methods' => ['BCA'],
    ]);

    $result2 = $apiInstance->createInvoice($create_invoice_request2);
    
    echo "✓ BCA Invoice Created!\n";
    echo "  Invoice ID: " . $result2['id'] . "\n";
    echo "  External ID: " . $result2['external_id'] . "\n";
    echo "  Amount: Rp " . number_format($result2['amount']) . "\n";
    echo "  Invoice URL: " . substr($result2['invoice_url'], 0, 50) . "...\n";
    echo "  Status: " . $result2['status'] . "\n";
    
} catch (\Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    if (method_exists($e, 'getFile')) {
        echo "  File: " . $e->getFile() . "\n";
        echo "  Line: " . $e->getLine() . "\n";
    }
}
