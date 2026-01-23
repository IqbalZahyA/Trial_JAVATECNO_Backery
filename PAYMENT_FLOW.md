# Alur Flow Pembayaran Xendit Modal Popup

## Diagram Alur Pembayaran

```
┌─────────────────────────────────────────────────────────────────┐
│ 1. USER MENGAKSES DASHBOARD                                     │
│    - Melihat daftar order dengan status PENDING                 │
│    - Tombol "DETAIL PEMBAYARAN" tersedia untuk order pending    │
└──────────────────────┬──────────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────────┐
│ 2. USER KLIK TOMBOL "DETAIL PEMBAYARAN"                         │
│    - JavaScript: openPaymentModal(orderId)                      │
│    - Modal popup muncul dengan loading state                    │
└──────────────────────┬──────────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────────┐
│ 3. MODAL LOAD DATA PESANAN                                      │
│    - Fetch API: GET /api/orders/pending                         │
│    - Menampilkan order yang dipilih                             │
│    - Total harga ditampilkan                                    │
└──────────────────────┬──────────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────────┐
│ 4. USER MEMILIH METODE PEMBAYARAN                               │
│    - Pilih: Dana, BNI, Permata, BRI, BCA                        │
│    - Radio button terupdate secara real-time                    │
└──────────────────────┬──────────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────────┐
│ 5. USER KLIK TOMBOL "BAYAR SEKARANG"                            │
│    - JavaScript: processPayment()                               │
│    - Loading indicator muncul di button                         │
└──────────────────────┬──────────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────────┐
│ 6. BACKEND: PROSES PEMBAYARAN                                   │
│    - Endpoint: POST /api/payment/create                         │
│    - Validasi: User ownership, order status                     │
│    - Buat external_id unique: order-{id}-{time}                │
│    - Call Xendit API: createInvoice()                           │
│    - Simpan external_id ke database                             │
└──────────────────────┬──────────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────────┐
│ 7. XENDIT INVOICE DIBUAT                                        │
│    - Return: invoice_url, invoice_id, amount                    │
│    - Order record diupdate dengan:                              │
│      * checkout_url (Xendit URL)                                │
│      * payment_channel (DANA/BNI/etc)                           │
│      * external_id                                              │
└──────────────────────┬──────────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────────┐
│ 8. MODAL TUTUP, CHECKOUT DIBUKA                                 │
│    - Modal popup tutup otomatis                                 │
│    - window.open(invoice_url, '_blank')                         │
│    - User diarahkan ke halaman Xendit di tab baru               │
└──────────────────────┬──────────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────────┐
│ 9. USER MELAKUKAN PEMBAYARAN DI XENDIT                          │
│    - Pilih method pembayaran (sudah dipilih saat order)         │
│    - Input nomor akun/transfer/scan QR                          │
│    - Verifikasi OTP jika diperlukan                             │
│    - Pembayaran berhasil                                        │
└──────────────────────┬──────────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────────┐
│ 10. XENDIT KIRIM CALLBACK WEBHOOK                               │
│     - POST /xendit/callback                                     │
│     - Data: external_id, status, amount, payment_method         │
│     - Match external_id dengan order di database                │
└──────────────────────┬──────────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────────┐
│ 11. UPDATE STATUS ORDER                                         │
│     - Cari order by external_id                                 │
│     - Status: pending → success                                 │
│     - payment_number diisi dengan payment_method                │
└──────────────────────┬──────────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────────┐
│ 12. DASHBOARD MENAMPILKAN STATUS BERHASIL                       │
│     - Tabel order update (perlu refresh browser)                │
│     - Status berubah: PENDING → LUNAS                           │
│     - Tombol pembayaran hilang                                  │
└─────────────────────────────────────────────────────────────────┘
```

## File-File Kunci

### 1. Route Definitions (routes/web.php)
```php
POST /api/payment/create       → OrderController@createPayment
GET  /api/orders/pending       → OrderController@getPendingOrders
POST /xendit/callback          → OrderController@callback
```

### 2. Frontend - Payment Modal (resources/views/components/payment-modal.blade.php)
**Fungsi Utama:**
- `PaymentModalApp.openModal(orderId)` - Buka modal
- `PaymentModalApp.loadOrders()` - Load data order dari API
- `PaymentModalApp.selectMethod(method)` - Pilih payment method
- `processPayment()` - Submit payment ke backend

**Events:**
- Klik tombol "DETAIL PEMBAYARAN" → `openPaymentModal(orderId)`
- Pilih method → UI update dengan radio button
- Klik "BAYAR SEKARANG" → fetch POST /api/payment/create

### 3. Backend - Order Controller (app/Http/Controllers/OrderController.php)
**Methods:**
- `store()` - Buat order baru
- `createPayment()` - Buat invoice Xendit
- `getPendingOrders()` - API get order pending
- `callback()` - Webhook dari Xendit

### 4. Database Schema
**Tabel Orders:**
- id (primary)
- user_id (foreign)
- cake_id (foreign)
- quantity
- total_price
- status (pending/success/cancelled)
- checkout_url (Xendit URL)
- payment_number (VA number atau payment ID)
- payment_channel (DANA/BNI/etc)
- external_id (Xendit external ID - UNIK)
- created_at / updated_at

## Keamanan

1. **Authentication Check**
   - Middleware `auth` pada API endpoints
   - Verifikasi `$order->user_id === auth()->id()`

2. **CSRF Protection**
   - X-CSRF-Token di setiap POST request
   - Diambil dari `<meta name="csrf-token">`

3. **Validation**
   - Order ID harus ada di database
   - Payment method harus dalam whitelist (DANA/BNI/etc)
   - Order status harus `pending` untuk bisa dibayar

4. **External ID Matching**
   - Setiap invoice punya external_id unique
   - Callback diverifikasi via external_id
   - Mencegah duplikasi atau pembayaran ganda

## Testing Checklist

- [ ] Migration sudah dijalankan (php artisan migrate)
- [ ] XENDIT_SECRET_KEY ada di .env
- [ ] Buat order baru via product detail
- [ ] Dashboard tampil dengan order pending
- [ ] Klik "DETAIL PEMBAYARAN" → modal muncul
- [ ] Pilih metode pembayaran
- [ ] Klik "BAYAR SEKARANG" → checkout Xendit terbuka di tab baru
- [ ] Input data test Xendit dan complete pembayaran
- [ ] Refresh dashboard → status berubah ke LUNAS
- [ ] Tombol pembayaran hilang (order sudah dibayar)

## Troubleshooting

| Problem | Solusi |
|---------|--------|
| Modal tidak muncul | Clear cache, cek browser console |
| API 404 | Pastikan routes sudah ditambahkan |
| API 403 Unauthorized | Login first, pastikan order milik user |
| Xendit error | Cek XENDIT_SECRET_KEY di .env |
| Status tidak berubah | Cek Xendit webhook settings |
| Duplicate invoice | Clear order atau gunakan different order |

## Customization Tips

**Menambah payment method:**
1. Edit `paymentMethods` array di modal
2. Pastikan Xendit support method tersebut
3. Update whitelist di `payment_method` validation

**Mengubah timeout invoice:**
- Edit `'invoice_duration' => 3600` (dalam detik)
- Default: 1 jam = 3600 detik

**Mengubah redirect URL setelah bayar:**
- Edit `'success_redirect_url' => route('dashboard')`
- Bisa diubah ke halaman terima kasih atau order detail

**Custom error messages:**
- Semua pesan ada di `PaymentModalApp.data`
- Bisa di-override atau translate ke bahasa lain
