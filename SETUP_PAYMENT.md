# Setup Pembayaran Xendit dengan Modal Popup

## Deskripsi Fitur
Sistem pembayaran sekarang menggunakan modal popup yang terintegrasi dalam aplikasi web Anda, tanpa perlu redirect ke website Xendit. Fitur ini memungkinkan user memilih metode pembayaran (Dana, BNI, Permata, BRI, BCA) dan langsung membayar dalam satu tempat.

## Alur Pembayaran

1. **User memesan kue** → Order tersimpan dengan status `pending`
2. **Dashboard menampilkan tombol "Detail Pembayaran"** → User klik tombol
3. **Modal popup muncul** → Menampilkan pilihan metode pembayaran
4. **User memilih metode** → Klik "Bayar Sekarang"
5. **Invoice Xendit dibuat** → URL checkout Xendit dibuka di tab baru
6. **User melakukan pembayaran** → Sesuai metode yang dipilih
7. **Callback dari Xendit** → Status order berubah menjadi `success`

## File-File yang Berubah

### 1. Backend - Controller
**File:** `app/Http/Controllers/OrderController.php`
- **`store()`** - Diubah untuk membuat order tanpa langsung membuat invoice
- **`createPayment()`** - NEW - API endpoint untuk membuat invoice Xendit
- **`getPendingOrders()`** - NEW - API untuk mengambil daftar order pending
- **`callback()`** - Menerima notifikasi pembayaran dari Xendit

### 2. Frontend - Routes
**File:** `routes/web.php`
- Tambahan route API:
  - `POST /api/payment/create` - Membuat invoice pembayaran
  - `GET /api/orders/pending` - Mengambil order yang pending

### 3. Frontend - Views & Components
**File:** `resources/views/components/payment-modal.blade.php` - NEW
- Modal popup untuk memilih metode pembayaran
- Menampilkan daftar order pending
- Mengirim request ke API untuk membuat invoice

**File:** `resources/views/dashboard.blade.php`
- Menambahkan tombol "Detail Pembayaran"
- Memanggil modal popup ketika button diklik

### 4. Database
**File:** `database/migrations/2026_01_22_000000_add_payment_fields_to_orders.php` - NEW
- Menambahkan kolom `payment_number` dan `payment_channel` jika belum ada

## Instalasi & Setup

### Step 1: Jalankan Migration
```bash
php artisan migrate
```

### Step 2: Pastikan .env sudah benar
```
XENDIT_SECRET_KEY=xnd_development_xxxxxxxxxx  # Test Mode
```

### Step 3: Clear Cache (Optional tapi disarankan)
```bash
php artisan config:cache
php artisan cache:clear
```

## Metode Pembayaran yang Tersedia

Saat ini terintegrasi dengan:
- **DANA** - Transfer via aplikasi Dana
- **BNI** - Virtual Account BNI
- **PERMATA** - Virtual Account Permata  
- **BRI** - Virtual Account BRI
- **BCA** - Virtual Account BCA

Untuk menambah metode, edit array `paymentMethods` di `payment-modal.blade.php`

## Testing

### Test Mode Xendit

Untuk testing pembayaran, gunakan nomor test dari Xendit:
- Buka invoice yang dibuat (otomatis buka di tab baru)
- Pilih metode pembayaran
- Gunakan data test dari Xendit

### Simulasi Pembayaran Berhasil

1. Buat order baru dari dashboard
2. Klik "Detail Pembayaran"
3. Pilih metode pembayaran
4. Klik "Bayar Sekarang"
5. Di halaman Xendit, complete pembayarannya (dengan data test)
6. Order status akan berubah ke `success`

## Xendit Webhook/Callback

Xendit akan mengirim callback ke: `POST /xendit/callback`

Endpoint ini akan update status order menjadi `success` jika pembayaran berhasil.

## Keamanan

- API endpoint dilindungi middleware `auth`
- Validasi user ownership sebelum payment creation
- Order hanya bisa dibayar jika status `pending`
- CSRF token diverifikasi di setiap request

## Troubleshooting

### Modal tidak muncul?
- Pastikan payment modal component sudah di-include di dashboard
- Cek console browser untuk JS errors
- Pastikan meta csrf-token ada di header HTML

### Invoice tidak terbuat?
- Cek `.env` XENDIT_SECRET_KEY
- Lihat error message di console/network tab
- Pastikan server bisa akses Xendit API

### Callback tidak jalan?
- Pastikan domain sudah terdaftar di Xendit Dashboard
- Cek Xendit webhook logs
- Verifikasi endpoint `/xendit/callback` accessible

## Customization

### Mengganti warna modal?
Edit `resources/views/components/payment-modal.blade.php` dan ganti class Tailwind

### Menambah order info?
Edit method `updateOrderInfo()` di payment modal script

### Mengubah pesan error?
Semua pesan ada di `PaymentModalApp.data` object

## Support

Jika ada masalah, check:
1. Browser console (F12 → Console tab)
2. Network tab untuk API requests
3. Laravel logs di `storage/logs/`
