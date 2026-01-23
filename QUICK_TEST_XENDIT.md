# ⚡ Quick Start: Test Real Xendit Payment

## Pastikan Setup Benar

### 1. Check `.env` file
```bash
cat .env | findstr XENDIT_SECRET_KEY
```

Output harus:
```
XENDIT_SECRET_KEY=xnd_development_0ib99ZjshSTmIdZ31L41rLkGxbztbo27fUKrckiGNkviXeyv0w1kXNnIxMbtjp
```

### 2. Verify Xendit SDK
```bash
composer show | findstr xendit
```

Output harus ada:
```
xendit/xendit-php  7.0.0  Xendit PHP SDK
```

## Testing Steps (2 Menit)

### Step 1: Start Laravel Server
```bash
php artisan serve
```

Output:
```
INFO  Server running on [http://127.0.0.1:8000]
```

### Step 2: Open Browser
```
http://localhost:8000
```
- Login dengan user account
- Jika belum ada, register dulu

### Step 3: Create Order
- Go to dashboard
- Click "Pesan" (Order) pada salah satu kue
- Pilih quantity
- Click "Beli"
- ✅ Payment modal should auto-open

### Step 4: Submit Payment (Test Dana)
```
1. Select metode: DANA
2. Input nomor HP: 08123456789 (bisa angka apapun)
3. Input PIN: 1234 (minimal 4 digit)
4. Click "Bayar"
```

### Step 5: Check Response
Jika success:
```json
{
  "success": true,
  "message": "Dana invoice dibuat. Invoice URL akan dikirim via email. Transaksi ID: 6971267998527717903847e7",
  "invoice_id": "6971267998527717903847e7",
  "invoice_url": "https://checkout-staging.xendit.co/web/...",
  "order_id": 1
}
```

Modal akan close → Dashboard auto-refresh

### Step 6: Verify in Xendit Dashboard
Login: https://dashboard.xendit.co

**Staging Environment (untuk test mode)**

Navigation:
```
Dashboard > Invoices
```

Search / Filter:
- Cari reference ID: `order-1-{timestamp}`
- Atau cari by amount: sesuai order total

Expected result:
```
Invoice ID: 6971267998527717903847e7
Reference ID: order-1-1769023000
Amount: Rp 50,000 (sesuai order total)
Payment Method: DANA
Status: PENDING
Created: [timestamp sekarang]
```

## Testing All Payment Methods

### Test Dana
```
Method: DANA
Phone: 08123456789
PIN: 1234
```
✅ Invoice created with DANA payment method

### Test BCA
```
Method: BCA
Rekening: 12345678901
Nama: Budi Santoso
```
✅ Invoice created with BCA payment method

### Test BNI
```
Method: BNI
Rekening: 98765432109
Nama: Ani Wijaya
```
✅ Invoice created with BNI payment method

### Test BRI
```
Method: BRI
Rekening: 11223344556
Nama: Citra Dewi
```
✅ Invoice created with BRI payment method

## Troubleshooting

### Invoice tidak muncul di Xendit?

**Check 1: Browser Console**
- Open DevTools (F12)
- Go to Network tab
- Cek request ke `POST /api/payment/process`
- Lihat response JSON

**Check 2: Response JSON**
Jika `"success": false` atau ada error:
```json
{
  "error": "Nomor rekening tidak valid (minimal 8 digit)"
}
```
→ Fix input validation, coba lagi

**Check 3: Laravel Log**
```bash
tail -f storage/logs/laravel.log
```

**Check 4: API Key**
```bash
php test_xendit_api.php
```
If error → XENDIT_SECRET_KEY salah/tidak ada

### Kenapa form tidak submit?

**Possible causes:**
1. Missing required fields (form validation)
2. JavaScript error (check console)
3. CSRF token issue (refresh page)
4. Network error

**Solution:**
- Check form validation messages
- Check browser console
- Try refresh page

### Invoice muncul tapi statusnya EXPIRED/FAILED?

**Normal jika:**
- Sudah lewat invoice duration (default 1 jam)
- Invoice dibuat beberapa jam lalu

**Solution:**
- Create fresh order → new invoice akan dibuat
- Invoice di-create fresh setiap kali submit payment

## Tips

1. **Test multiple payment methods** → verify all work
2. **Check Xendit Dashboard real-time** → lihat invoice muncul instant
3. **Keep browser console open** → debug errors instantly
4. **Check database directly**:
   ```bash
   php artisan tinker
   > Order::latest()->first()
   ```
   Should show: `checkout_url`, `payment_channel`, `external_id` populated

5. **Integration test sequence**:
   ```
   Create order → Open modal → Select method → Submit form
   → Check response JSON → Verify invoice in Xendit → Check DB
   ```

## Command Reference

```bash
# Start server
php artisan serve

# Test Xendit API directly
php test_xendit_api.php

# Check logs
tail -f storage/logs/laravel.log

# Interactive shell
php artisan tinker
> Order::with('cake')->latest()->first()

# Migrate if needed
php artisan migrate

# Clear cache
php artisan cache:clear
```

## Expected Flow

```
✅ Form submit
  ├─ Input validation pass
  ├─ POST /api/payment/process
  ├─ Xendit Invoice API call
  ├─ Invoice created
  ├─ Order updated
  ├─ Response success
  └─ Modal close + refresh

✅ Xendit Dashboard
  └─ Invoice visible with PENDING status
```

## Success Criteria

- [ ] Form submit tidak error
- [ ] Response JSON berisi invoice_id
- [ ] Invoice muncul di Xendit Dashboard dalam 1 detik
- [ ] Invoice amount sesuai order total
- [ ] Invoice status PENDING
- [ ] Invoice payment method sesuai pilihan (DANA/BCA/BNI/BRI)
- [ ] Order di database ter-update dengan checkout_url
- [ ] Dapat create multiple invoices (order baru = invoice baru)

## Status: ✅ READY FOR TESTING

Semuanya sudah ready. Tinggal test sekarang!
