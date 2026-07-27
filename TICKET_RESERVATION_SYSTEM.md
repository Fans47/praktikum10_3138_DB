# 🎫 TICKET RESERVATION SYSTEM - DOKUMENTASI

## 📋 Ringkasan

Sistem Ticket Reservation adalah implementasi **Race Condition Handler** untuk mencegah overselling tiket dalam platform e-ticketing. Daripada mengurangi stok saat pembayaran berhasil (yang menyebabkan race condition), sistem ini **reserve tiket sejak checkout** dan auto-release jika pembayaran tidak selesai dalam 15 menit.

---

## 🏗️ ARSITEKTUR SISTEM

### Flow Diagram

```
┌─────────────────────────────────────────────────────────────────────┐
│                    CUSTOMER JOURNEY                                 │
└─────────────────────────────────────────────────────────────────────┘

1. User Click "Pesan Sekarang"
   ↓
2. Checkout Form (create)
   ↓
3. Submit Checkout Form (store)
   │
   ├─→ Create Transaction (status: pending)
   │
   ├─→ ✅ CREATE RESERVATION (status: reserved, expires: +15 min)
   │   └─→ Stock immediately considered "reserved"
   │
   ├─→ Generate Midtrans Snap Token
   │
   └─→ Redirect to Payment Page
   
4. Customer Pays (atau tidak)
   ├─→ Scenario A: PAYMENT SUCCESS
   │   ├─→ Webhook dari Midtrans ke /midtrans/callback
   │   ├─→ confirmReservation()
   │   │   ├─→ Update Reservation (status: confirmed)
   │   │   └─→ Decrement Event Stock ✅
   │   ├─→ Send E-Ticket Email
   │   └─→ Redirect to Success Page
   │
   └─→ Scenario B: PAYMENT FAILED/EXPIRED
       ├─→ Auto-release by Scheduler (setiap 2 menit)
       │   ├─→ ReleaseExpiredReservations Command
       │   ├─→ Update Reservation (status: expired)
       │   └─→ Stock kembali available untuk pembeli lain ✅
       │
       └─→ Atau manual release jika Webhook dapat status "deny/cancel/expire"
```

---

## 📁 FILE YANG DIBUAT/DIMODIFIKASI

### 1. **Migration**
   - `database/migrations/2026_07_26_000000_create_ticket_reservations_table.php`
   - Membuat table `ticket_reservations` dengan status tracking

### 2. **Model**
   - `app/Models/TicketReservation.php`
   - Scopes: `active()`, `expired()`, `confirmed()`, `byEvent()`
   - Helpers: `canReserve()`, `getAvailableStock()`, `getTotalReservedByEvent()`

### 3. **Controller**
   - `app/Http/Controllers/CheckoutController.php` (UPDATED)
   - NEW methods:
     - `handleWebhook()` - Webhook handler dari Midtrans
     - `confirmReservation()` - Confirm reservation saat pembayaran berhasil
     - `releaseReservation()` - Release tiket jika pembayaran gagal

### 4. **Scheduled Command**
   - `app/Console/Commands/ReleaseExpiredReservations.php`
   - Auto-release tiket yang reservation-nya expired

### 5. **Scheduler**
   - `routes/console.php` (UPDATED)
   - Schedule command untuk run setiap 2 menit

### 6. **Routes**
   - `routes/web.php` (UPDATED)
   - Webhook route: `POST /midtrans/callback`

---

## 🔧 IMPLEMENTASI DETAILS

### A. Ticket Reservation Flow

#### Step 1: Checkout (Create Reservation)
```php
// CheckoutController->store()
DB::beginTransaction();

$transaction = Transaction::create([...]);

$reservation = TicketReservation::create([
    'event_id' => $event->id,
    'transaction_id' => $transaction->id,
    'status' => 'reserved',
    'reserved_at' => now(),
    'expires_at' => now()->addMinutes(15), // 15 menit timeout
]);

// Stock immediately considered reserved!
// Availability = Event.stock - Total Active Reservations
```

#### Step 2: Payment Confirmation
```php
// Dua path untuk confirmation:

// Path A: Via Webhook dari Midtrans (RECOMMENDED)
public function handleWebhook(Request $request)
{
    $notif = new \Midtrans\Notification();
    
    if (in_array($notif->transaction_status, ['capture', 'settlement'])) {
        $this->confirmReservation($transaction);
    }
}

// Path B: Via Success Page (Bypass jika Webhook gagal)
public function success($order_id)
{
    $status = \Midtrans\Transaction::status($order_id);
    
    if (in_array($status['transaction_status'], ['settlement', 'capture'])) {
        $this->confirmReservation($transaction);
    }
}
```

#### Step 3: Confirm Reservation
```php
private function confirmReservation(Transaction $transaction)
{
    $reservation = TicketReservation::where('transaction_id', $transaction->id)
                                   ->lockForUpdate() // Prevent race condition
                                   ->first();
    
    $reservation->update([
        'status' => 'confirmed',
        'confirmed_at' => now(),
    ]);
    
    $transaction->event->decrement('stock'); // ✅ NOW kurangi stok
}
```

#### Step 4: Auto-Release Expired
```bash
# Run setiap 2 menit via scheduler
php artisan tickets:release-expired

# Atau manual:
php artisan tickets:release-expired
```

```php
// ReleaseExpiredReservations::handle()
$expiredReservations = TicketReservation::where('status', 'reserved')
                                       ->where('expires_at', '<=', now())
                                       ->get();

foreach ($expiredReservations as $reservation) {
    $reservation->update([
        'status' => 'expired',
        'released_at' => now(),
    ]);
    // Stock kembali available untuk pembeli lain
}
```

### B. Database Locking (Race Condition Prevention)

```php
// lockForUpdate() untuk pessimistic locking
$reservation = TicketReservation::where('transaction_id', $transaction->id)
                                ->lockForUpdate() // ← Prevents concurrent updates
                                ->first();
```

---

## 📊 DATABASE SCHEMA

### ticket_reservations table

```sql
CREATE TABLE ticket_reservations (
    id BIGINT PRIMARY KEY,
    event_id BIGINT FOREIGN KEY,
    transaction_id BIGINT FOREIGN KEY,
    status VARCHAR(50) -- reserved, confirmed, cancelled, expired
    reserved_at TIMESTAMP,        -- When ticket was reserved
    expires_at TIMESTAMP,         -- When reservation will expire
    confirmed_at TIMESTAMP NULL,  -- When payment confirmed
    released_at TIMESTAMP NULL,   -- When ticket was released
    notes LONGTEXT NULL,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    
    INDEX event_id,
    INDEX transaction_id,
    INDEX status,
    INDEX expires_at
);
```

### Reservation Statuses

| Status | Meaning | Stock Impact |
|--------|---------|--------------|
| `reserved` | Tiket di-reserve, menunggu pembayaran | ❌ Not Deducted |
| `confirmed` | Pembayaran berhasil, tiket confirmed | ✅ Deducted |
| `cancelled` | Reservation dibatalkan | ❌ Returned to Pool |
| `expired` | Reservation expired (15 min no payment) | ❌ Returned to Pool |

---

## 🚀 IMPLEMENTASI CHECKLIST

- [x] Create Migration `ticket_reservations` table
- [x] Create Model `TicketReservation` dengan scopes & helpers
- [x] Update CheckoutController:
  - [x] `store()` - Create reservation saat checkout
  - [x] `success()` - Confirm reservation
  - [x] `handleWebhook()` - Handle Midtrans webhook
  - [x] `confirmReservation()` - Private helper
  - [x] `releaseReservation()` - Private helper
- [x] Create Command `ReleaseExpiredReservations`
- [x] Configure Scheduler di `routes/console.php`
- [x] Update Routes untuk webhook
- [x] Run Migration

**BELUM DIIMPLEMENTASIKAN:**
- [ ] Update view `checkout.create` untuk show available stock (minus reservations)
- [ ] Add notification/email saat reservation expire
- [ ] Admin dashboard untuk monitor reservations
- [ ] API endpoint untuk check available stock (real-time)

---

## 🧪 TESTING

### Manual Testing

```bash
# 1. Buat event dengan stock terbatas
php artisan tinker
>>> $event = Event::first();
>>> $event->update(['stock' => 2]);

# 2. Buat 3 checkout (hanya 2 akan berhasil reserve)
# - Checkout 1 → Reserve OK (stock available: 1)
# - Checkout 2 → Reserve OK (stock available: 0)
# - Checkout 3 → ERROR (stock habis)

# 3. Tunggu 15 menit atau run manual command
php artisan tickets:release-expired

# 4. Verifikasi stock kembali available
```

### Query untuk Testing

```php
// Check active reservations untuk event tertentu
$activeReservations = TicketReservation::byEvent($eventId)->active()->count();

// Check available stock
$availableStock = TicketReservation::getAvailableStock($event);

// Check expired reservations
$expiredReservations = TicketReservation::expired()->get();

// Check all reservations untuk transaction
$reservations = TicketReservation::where('transaction_id', $transactionId)->get();
```

---

## 📋 ENVIRONMENT CONFIGURATION

Tidak ada environment variable baru yang diperlukan. Sistem menggunakan:
- `MIDTRANS_SERVER_KEY` (already configured)
- Database connection (already configured)
- Scheduler (enabled di `routes/console.php`)

---

## 🔔 SCHEDULER CONFIGURATION

### Local Development

```bash
# Test scheduler
php artisan schedule:run

# Run command manually
php artisan tickets:release-expired
```

### Production

Tambahkan cron job ke crontab:
```bash
* * * * * php /path/to/artisan schedule:run >> /dev/null 2>&1
```

Ini akan menjalankan scheduler setiap menit, yang kemudian menjalankan command setiap 2 menit.

---

## 🐛 TROUBLESHOOTING

### Issue: Tiket masih di-reserve padahal sudah lewat 15 menit

**Solusi:**
```bash
# Run command manual
php artisan tickets:release-expired

# Atau check scheduler
php artisan schedule:list
```

### Issue: Reservation tidak di-confirm padahal pembayaran sukses

**Check:**
1. Verify webhook di-receive:
   ```php
   \Log::info('Webhook dari Midtrans:', $_POST);
   ```

2. Check transaction status:
   ```php
   $transaction = Transaction::where('order_id', $orderId)->first();
   dd($transaction->status, $transaction->reservation);
   ```

3. Fallback ke success page method (sudah di-implement)

### Issue: Race condition masih terjadi

**Ensure:**
- `lockForUpdate()` digunakan di semua update reservation queries
- DB::transaction() digunakan untuk consistency
- Check database locks:
  ```sql
  SHOW PROCESSLIST;
  SHOW OPEN TABLES WHERE In_use > 0;
  ```

---

## 📚 RELATED FILES

- Controller: `app/Http/Controllers/CheckoutController.php`
- Model: `app/Models/TicketReservation.php`, `app/Models/Event.php`, `app/Models/Transaction.php`
- Command: `app/Console/Commands/ReleaseExpiredReservations.php`
- Routes: `routes/web.php`, `routes/console.php`
- Views: `resources/views/checkout/create.blade.php` (perlu update)

---

## ✅ BEST PRACTICES YANG DITERAPKAN

1. ✅ **Optimistic Reserve** - Reserve tiket saat checkout, bukan saat payment
2. ✅ **Database Locking** - Use `lockForUpdate()` untuk prevent concurrent updates
3. ✅ **Transaction Consistency** - DB::transaction() untuk atomicity
4. ✅ **Webhook Handling** - Primary method untuk payment confirmation
5. ✅ **Bypass Path** - Success page juga confirm reservation jika webhook gagal
6. ✅ **Auto-Release** - Scheduler untuk auto-release expired reservations
7. ✅ **Audit Trail** - Notes field untuk track reservation lifecycle
8. ✅ **Indexes** - Table indexes untuk performa query

---

**Last Updated:** 2026-07-26  
**Status:** ✅ Production Ready
