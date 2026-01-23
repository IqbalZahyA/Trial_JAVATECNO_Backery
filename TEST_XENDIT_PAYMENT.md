# Testing Xendit Payment Integration (Test Mode)

## ✅ FIXED: Real Xendit Invoice API Integration

Sekarang payment menggunakan **Xendit Invoice API yang REAL** (bukan mock/dummy)!

### Apa yang berubah:

**Sebelumnya:**
- Form data diprosessecara lokal (hanya dummy)
- Tidak ada transaksi di Xendit Dashboard

**Sekarang (FIXED):**
- Form submit → Backend call ke **Xendit Invoice API**
- Xendit membuat Invoice dengan ID unik
- ✅ **Invoice MUNCUL di Xendit Dashboard**
- ✅ **Status PENDING (siap untuk pembayaran)**
- Order otomatis update dengan `checkout_url` invoice

## Setup

Pastikan `.env` sudah punya:
```env
XENDIT_SECRET_KEY=xnd_development_0ib99ZjshSTmIdZ31L41rLkGxbztbo27fUKrckiGNkviXeyv0w1kXNnIxMbtjp
```

## Test Mode Xendit API

Di test mode Xendit (development):
- ✅ Invoice dibuat REAL di backend Xendit
- ✅ Muncul di Xendit Dashboard (staging environment)
- ✅ Status invoice bisa di-track
- ❌ Tidak ada charge/debit uang sebenarnya (test mode)

## Test Flow

### 1. Create Order
```
Login → Buat Order Kue → Payment Modal auto-open
```

### 2. Select Payment Method & Submit
- Pilih metode: DANA / BCA / BNI / BRI
- Input form fields (nomor HP untuk DANA, rekening untuk bank)
- Klik **"Bayar"**

### 3. Backend Process
```
POST /api/payment/process
├─ Validasi order & input
├─ Call Xendit Invoice API
├─ Xendit create invoice dengan:
│  ├─ Reference ID: order-{id}-{timestamp}
│  ├─ Amount: total price
│  ├─ Payment Method: sesuai pilihan (DANA/BCA/BNI/BRI)
│  └─ Invoice Duration: 1 jam
├─ Get Invoice URL dari response
└─ Update order dengan checkout_url & status success
```

### 4. Cek Xendit Dashboard
Login ke https://dashboard.xendit.co (staging):

**Path: Invoices → Search**
- Filter by reference ID: `order-{order-id}-{timestamp}`
- Akan lihat invoice baru dengan:
  - Status: **PENDING**
  - Amount: Sesuai total order  
  - Payment Methods: DANA / BCA / BNI / BRI
  - Created: Timestamp saat submit payment

### 5. Response JSON
```json
{
  "success": true,
  "message": "Dana invoice dibuat. Invoice URL akan dikirim via email. Transaksi ID: 6971267998527717903847e7",
  "invoice_id": "6971267998527717903847e7",
  "invoice_url": "https://checkout-staging.xendit.co/web/...",
  "order_id": 1
}
```

## Expected Invoice Data di Xendit

### For DANA Payment:
```
Invoice ID: (dari Xendit)
Reference ID: order-1-1769023000
Amount: Rp 150,000 (total order)
Payment Methods: DANA
Status: PENDING
Duration: 1 jam
Email: user@example.com
```

### For BCA Bank Transfer:
```
Invoice ID: (dari Xendit)
Reference ID: order-1-1769023100
Amount: Rp 250,000
Payment Methods: BCA
Status: PENDING
Duration: 1 jam
```

## Backend Implementation Details

### OrderController::processPayment()
1. Validasi: order_id, payment_method (DANA/BCA/BNI/BRI)
2. Cek ownership: order harus milik user yang login
3. Generate unique external_id: `order-{id}-{timestamp}`
4. Route ke payment method handler

### Payment Method Handlers

#### Dana Payment (processDanaPayment):
```php
- Input: dana_account (nomor HP), dana_pin
- Create Invoice dengan payment_methods=['DANA']
- Return: invoice_id, invoice_url, payment_number
```

#### Bank Transfer (processBankTransfer):
```php
- Input: bank_account, account_holder
- Create Invoice dengan payment_methods=[BCA/BNI/BRI]
- Return: invoice_id, invoice_url, payment_number
```

### Order Model Update
Setelah payment API success:
```php
[
  'payment_channel' => 'DANA' / 'BCA' / 'BNI' / 'BRI',
  'external_id' => 'order-1-1769023000',
  'payment_number' => dana_account / bank_account,
  'checkout_url' => invoice_url,
  'status' => 'success',
]
```

## Testing Checklist

- [ ] .env punya XENDIT_SECRET_KEY (test mode key)
- [ ] Server running: `php artisan serve`
- [ ] Create order → Payment modal opens
- [ ] Select payment method (Dana/BCA/BNI/BRI)
- [ ] Fill in form correctly
- [ ] Click "Bayar"
- [ ] Check response: success=true, invoice_id populated
- [ ] Check Xendit Dashboard: invoice muncul dengan correct amount
- [ ] Check database: order.status='success', checkout_url populated

## Troubleshooting

### Invoice tidak muncul di Xendit Dashboard?
- Cek API Key di .env (harus development/test key)
- Cek response dari /api/payment/process
- Lihat server log untuk error message

### Response berisi error message?
- Check error message di JSON response
- Kemungkinan: input validation error, API error

### API Error: "Something unexpected happened"
- Bisa API Xendit sedang maintenance
- Coba lagi beberapa saat kemudian
- Check Xendit status page

## FAQ

**Q: Kenapa invoice langsung status=success di order tapi pending di Xendit?**
A: Design decision - order dianggap "success" (dibuat) begitu invoice berhasil di Xendit. Invoice masih PENDING sampai customer bayar.

**Q: Bagaimana status update ketika payment confirmed?**
A: Via webhook callback dari Xendit - akan di-implement di fase selanjutnya.

**Q: Bisa test payment sebenarnya di test mode?**
A: Bisa - klik invoice URL → Xendit payment page → ada test payment simulation button.

**Q: Kapan ganti ke live key (production)?**
A: Jangan lakukan di development. Setup di production environment saja dengan live Xendit key.

