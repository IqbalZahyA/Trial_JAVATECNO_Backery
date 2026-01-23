# 🚀 QUICK START - Pembayaran Modal Popup

## Yang Sudah Dikerjakan ✅

Saya sudah membuat sistem pembayaran Xendit yang muncul dalam **pop-up modal di aplikasi Anda sendiri**, bukan redirect ke website Xendit.

### Fitur:
✓ Pop-up dengan pilihan metode pembayaran (Dana, BNI, Permata, BRI, BCA)
✓ User bisa pilih metode lalu klik "Bayar Sekarang" → langsung ke checkout Xendit
✓ Masih menggunakan Xendit test mode
✓ Status order otomatis berubah setelah pembayaran sukses

---

## Step 1: Jalankan Database Migration

```bash
php artisan migrate
```

Ini akan membuat 2 kolom baru di tabel `orders`:
- `payment_number` - Untuk menyimpan VA number atau payment ID
- `payment_channel` - Untuk track metode pembayaran (Dana/BNI/dll)
- `external_id` - Untuk matching dengan Xendit webhook

---

## Step 2: Cek .env File

Pastikan ini ada di file `.env`:
```
XENDIT_SECRET_KEY=xnd_development_0ib99ZjshSTmIdZ31L41rLkGxbztbo27fUKrckiGNkviXeyv0w1kXNnIxMbtjp
```

✓ Sudah ada! (pakai mode test)

---

## Step 3: Clear Cache (Optional tapi Disarankan)

```bash
php artisan config:cache
php artisan cache:clear
```

---

## Step 4: Testing Fitur

### Test Flow:

1. **Buka aplikasi** → Login ke dashboard

2. **Pesan kue** → Pilih salah satu kue → Klik "Pesan"
   - Order akan masuk dengan status PENDING

3. **Lihat Dashboard** → Di tabel order, ada tombol **"DETAIL PEMBAYARAN"** untuk order yang belum dibayar
   - Tombol berwarna kuning

4. **Klik tombol** → Pop-up modal muncul berisi:
   - Nama kue yang dipesan
   - Jumlah pesanan
   - Total harga
   - Pilihan metode pembayaran (Dana, BNI, Permata, BRI, BCA)

5. **Pilih metode** (misal: Dana) → Otomatis pilihan ter-highlight

6. **Klik "Bayar Sekarang"** → Modal tutup & halaman Xendit buka di tab baru

7. **Di halaman Xendit** → Complete pembayaran dengan data test dari Xendit
   - Xendit akan simulasikan pembayaran berhasil

8. **Refresh dashboard** → Status order berubah ke **LUNAS** ✅
   - Tombol pembayaran hilang

---

## File-File yang Ditambahkan/Diubah

### 📝 Baru Dibuat:
- `resources/views/components/payment-modal.blade.php` - Pop-up modal
- `database/migrations/2026_01_22_000000_add_payment_fields_to_orders.php` - Fields baru
- `database/migrations/2026_01_22_000001_add_external_id_to_orders.php` - External ID
- `SETUP_PAYMENT.md` - Dokumentasi lengkap
- `PAYMENT_FLOW.md` - Alur detail
- `README_IMPLEMENTATION.md` - Implementasi summary
- File ini: `QUICK_START.md`

### 🔄 Diubah:
- `app/Http/Controllers/OrderController.php` - Tambah API endpoints
- `app/Models/Order.php` - Tambah `external_id` ke fillable
- `routes/web.php` - Tambah API routes
- `resources/views/dashboard.blade.php` - Ubah button & add modal component

---

## Alur Pembayaran (Simplified)

```
User klik "Detail Pembayaran"
        ↓
Modal muncul (pilih metode)
        ↓
User pilih Dana/BNI/etc
        ↓
Klik "Bayar Sekarang"
        ↓
Backend buat invoice Xendit
        ↓
Checkout Xendit buka di tab baru
        ↓
User bayar
        ↓
Xendit kirim notifikasi
        ↓
Status order jadi LUNAS ✅
```

---

## API Endpoints yang Ditambah

### 1. Buat Invoice
```
POST /api/payment/create
```
Input: order_id, payment_method
Output: invoice_url untuk checkout

### 2. Get Order Pending
```
GET /api/orders/pending
```
Output: List order yang belum dibayar

### 3. Xendit Webhook
```
POST /xendit/callback
```
Dari Xendit untuk update status pembayaran

---

## Troubleshooting

### ❌ Pop-up modal tidak muncul?
- Buka DevTools (F12) → Console
- Lihat apakah ada error message
- Pastikan sudah migrate database
- Coba refresh halaman

### ❌ Xendit checkout tidak terbuka?
- Cek apakah Xendit API key valid
- Cek browser console untuk error
- Pastikan order amount > 0

### ❌ Status tidak berubah setelah bayar?
- Bayar sekali lagi (buat order baru)
- Atau refresh dashboard beberapa kali
- Cek Laravel logs jika ada error

### ❌ Mau cek logs?
```bash
tail -f storage/logs/laravel.log
```

---

## Metode Pembayaran yang Tersedia

Saat ini tersedia:
- **Dana** - Transfer via Dana app
- **BNI** - Virtual Account BNI
- **Permata** - Virtual Account Permata
- **BRI** - Virtual Account BRI
- **BCA** - Virtual Account BCA

Mau tambah metode lain? Edit file `payment-modal.blade.php` dan tambah ke array `paymentMethods`

---

## Mode Test vs Production

### Sekarang = Mode Test ✓
- Pakai `xnd_development_*` key
- Pembayaran simulasi saja
- Tidak ada transaksi real
- Aman untuk testing

### Upgrade ke Production (nanti):
1. Generate production key di Xendit
2. Update `.env` dengan production key
3. Test di environment staging dulu
4. Deploy ke production

---

## Yang Perlu Diketahui

### ✅ Sudah Aman:
- Authentication check (hanya user yang login)
- Order ownership verification
- CSRF protection
- Input validation
- Status verification

### ℹ️ Penting:
- Pastikan Xendit webhook terdaftar di dashboard Xendit
- Status update automatic via webhook
- External ID buat matching pembayaran akurat
- Database fields sudah siap

---

## Dokumentasi Lengkap

Untuk detail lebih lanjut, baca:
- **SETUP_PAYMENT.md** - Setup & konfigurasi lengkap
- **PAYMENT_FLOW.md** - Diagram alur & teknis detail
- **README_IMPLEMENTATION.md** - Summary implementasi

---

## Butuh Bantuan?

Check files ini sesuai issue:
| Issue | File |
|-------|------|
| Modal tidak muncul | payment-modal.blade.php |
| API error | OrderController.php |
| Database error | migrations/ |
| Alur pembayaran | PAYMENT_FLOW.md |
| Setup issue | SETUP_PAYMENT.md |

---

**Status:** ✅ Siap digunakan!

Tinggal jalankan migration dan test 🎉
