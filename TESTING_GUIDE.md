# 🧪 TESTING & IMPLEMENTATION GUIDE

## ⚡ Quick Start

### 1. Run Migration (✅ Already Done)
```bash
php artisan migrate --force
```

### 2. Test Commands Available

```bash
# Monitor all events' reservations
php artisan tickets:monitor

# Monitor specific event
php artisan tickets:monitor 1

# Release expired reservations (manual)
php artisan tickets:release-expired
```

---

## 🔬 TEST SCENARIOS

### Scenario 1: Basic Checkout & Auto-Release

**Objective:** Verify tiket di-reserve dan auto-release setelah 15 menit

**Steps:**
1. Create/update event dengan stock terbatas:
   ```php
   // Via Tinker
   $event = Event::find(1);
   $event->update(['stock' => 2]);
   ```

2. Open browser: `http://localhost:8000/events/1` → Checkout
   
3. Fill form, submit checkout
   - ✅ Should redirect to payment page
   - ✅ Reservation created with status 'reserved'
   - ✅ Available stock decreased: 2 - 1 = 1

4. Check via command:
   ```bash
   php artisan tickets:monitor 1
   # Output: Active Reservations: 1
   ```

5. Wait 15 minutes (atau set `expires_at` menjadi past time untuk testing)
   ```php
   // Via Tinker - set expired untuk testing
   $reservation = TicketReservation::first();
   $reservation->update(['expires_at' => now()->subMinutes(1)]);
   ```

6. Run release command:
   ```bash
   php artisan tickets:release-expired
   # Output: Released 1 tiket
   ```

7. Verify available stock restored:
   ```bash
   php artisan tickets:monitor 1
   # Output: Available for Purchase: 2
   ```

---

### Scenario 2: Payment Success & Confirmation

**Objective:** Verify tiket di-confirm setelah pembayaran berhasil

**Steps:**
1. Checkout → Payment page
   - ✅ Reservation status: 'reserved'
   - ✅ Stock reduced: 2 - 1 = 1

2. Simulate payment success (Midtrans callback):
   ```php
   // Via Tinker - simulate webhook
   $transaction = Transaction::latest()->first();
   
   // Simulate payment received
   $transaction->update(['status' => 'success']);
   
   // Manually trigger webhook handler
   $checkout = new \App\Http\Controllers\CheckoutController();
   $checkout->handleWebhook(new \Illuminate\Http\Request());
   ```

3. Or use Midtrans sandbox testing:
   - Go to payment page
   - Use test card: 4811111111111114
   - Complete payment

4. Verify via command:
   ```bash
   php artisan tickets:monitor 1
   # Output: Confirmed Reservations: 1
   # Output: Available for Purchase: 1
   ```

5. Check database:
   ```php
   $reservation = TicketReservation::first();
   dd($reservation->status); // Should be 'confirmed'
   
   $event->fresh();
   dd($event->stock); // Should be reduced (1)
   ```

---

### Scenario 3: Multiple Concurrent Reservations

**Objective:** Verify race condition prevention dengan multiple checkouts

**Steps:**
1. Event stock: 2
   ```php
   Event::find(1)->update(['stock' => 2]);
   ```

2. Open 3 browser tabs
   - Tab 1, 2, 3: Navigate to `/checkout/1`

3. Submit all 3 checkout forms rapidly:
   - ✅ Checkout 1: Reserved OK (available: 1)
   - ✅ Checkout 2: Reserved OK (available: 0)
   - ❌ Checkout 3: Error (stock habis)

4. Verify:
   ```bash
   php artisan tickets:monitor 1
   # Output: Active Reservations: 2
   # Output: Available for Purchase: 0
   ```

5. Payment:
   - Tab 1: Complete payment
     - Reservation → confirmed
     - Stock → final deducted
   - Tab 2: Let expire (15 min)
     - Reservation → expired
     - Stock → returned

6. Result: Stock normal again
   ```bash
   php artisan tickets:monitor 1
   # Output: Available for Purchase: 1 (for Tab 3 to retry)
   ```

---

### Scenario 4: Payment Failure / Expired

**Objective:** Verify tiket di-release saat payment gagal

**Steps:**
1. Checkout & go to payment
   - ✅ Reservation created: 'reserved'
   - ✅ Stock reduced

2. Simulate payment timeout (Midtrans):
   - Wait 15 minutes, atau via Tinker:
   ```php
   $reservation = TicketReservation::first();
   $reservation->update(['expires_at' => now()->subMinutes(1)]);
   ```

3. Run release command:
   ```bash
   php artisan tickets:release-expired
   # Output: Released 1 tiket
   ```

4. Verify status:
   ```bash
   php artisan tickets:monitor 1
   # Output: Expired Reservations: 1
   # Output: Available for Purchase: 2 (restored)
   ```

---

## 🔍 MONITORING COMMANDS

### Check Active Reservations
```bash
php artisan tickets:monitor

# Output:
# 📊 MONITORING TICKET RESERVATIONS
# ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
# 📌 Jazz Night (ID: 1)
#    Total Stock: 2
#    Active Reservations: 1
#    Confirmed Reservations: 1
#    Expired Reservations: 0
#    Available for Purchase: 0
#    📋 Active Reservations:
#       - TRX: TRX-1722051234-AbCd2 | John Doe | 12 min left
```

### Check Specific Event
```bash
php artisan tickets:monitor 1
```

### Release Expired (Manual)
```bash
php artisan tickets:release-expired

# Output:
# 🔄 Memulai proses release expired ticket reservations...
# 📋 Ditemukan 2 expired reservations
#   ✓ Released: Reservation ID 1 (Transaction: TRX-xxx)
#   ✓ Released: Reservation ID 2 (Transaction: TRX-yyy)
# 📊 SUMMARY:
#    Released: 2
#    Failed: 0
#    Total Processed: 2
# ✅ Proses selesai!
```

---

## 📱 API FOR REAL-TIME STATUS

### Get Available Stock (for Frontend)
```php
// Create API endpoint in EventController

public function getAvailableStock(Event $event)
{
    $availableStock = \App\Models\TicketReservation::getAvailableStock($event);
    
    return response()->json([
        'event_id' => $event->id,
        'total_stock' => $event->stock,
        'available_stock' => $availableStock,
        'reserved_count' => \App\Models\TicketReservation::getTotalReservedByEvent($event->id),
    ]);
}

// Route: GET /api/events/{event}/available-stock
```

### Use in Frontend (JavaScript)
```javascript
fetch(`/api/events/${eventId}/available-stock`)
    .then(res => res.json())
    .then(data => {
        document.getElementById('available-stock').textContent = data.available_stock;
        document.getElementById('total-stock').textContent = data.total_stock;
    });
```

---

## 🐛 DEBUGGING TIPS

### Check All Reservations
```php
// Via Tinker
$reservations = \App\Models\TicketReservation::with('transaction', 'event')->get();
$reservations->each(function($r) {
    echo $r->transaction->order_id . " | " . $r->status . " | expires: " . $r->expires_at->diffInMinutes(now()) . " min\n";
});
```

### Check Transaction Status
```php
$transaction = \App\Models\Transaction::where('order_id', 'TRX-xxx')->first();
dd([
    'order_id' => $transaction->order_id,
    'status' => $transaction->status,
    'reservation' => $transaction->reservation(),
    'event_stock' => $transaction->event->stock,
]);
```

### Manually Confirm Reservation
```php
$transaction = \App\Models\Transaction::where('order_id', 'TRX-xxx')->first();
$checkout = new \App\Http\Controllers\CheckoutController();
$checkout->confirmReservation($transaction);
```

### Manually Release Reservation
```php
$transaction = \App\Models\Transaction::where('order_id', 'TRX-xxx')->first();
$checkout = new \App\Http\Controllers\CheckoutController();
$checkout->releaseReservation($transaction, 'Manual release for testing');
```

---

## ✅ CHECKLIST SEBELUM PRODUCTION

- [ ] Run migration: `php artisan migrate`
- [ ] Test command available:
  ```bash
  php artisan tickets:monitor
  php artisan tickets:release-expired
  ```
- [ ] Verify webhook route configured:
  ```bash
  php artisan route:list | grep midtrans
  ```
- [ ] Test checkout flow end-to-end
- [ ] Test with real Midtrans (or keep sandbox)
- [ ] Setup cron for scheduler:
  ```bash
  * * * * * php /path/to/artisan schedule:run >> /dev/null 2>&1
  ```
- [ ] Monitor logs: `tail -f storage/logs/laravel.log`
- [ ] Verify DB indexes created:
  ```sql
  SHOW INDEXES FROM ticket_reservations;
  ```
- [ ] Test edge cases:
  - [x] Multiple concurrent checkouts
  - [x] Payment timeout
  - [x] Webhook failure (bypass path)
  - [x] Stock exactly zero

---

## 📊 PERFORMANCE NOTES

**Database Indexes:**
- `event_id` - Fast lookup per event
- `transaction_id` - Fast lookup per transaction
- `status` - Fast filtering by status
- `expires_at` - Fast sorting for auto-release

**Query Performance:**
```php
// Optimized query dengan indexes
TicketReservation::where('status', 'reserved')
                 ->where('expires_at', '<=', now())
                 ->limit(1000) // Process in batches
                 ->get();
```

**Locking Strategy:**
- `lockForUpdate()` used untuk prevent race conditions
- Keeps locks minimal (only on update operation)
- No deadlock risk karena ordered locking

---

## 🚀 DEPLOYMENT NOTES

### Production Setup
1. Run migrations: `php artisan migrate --force`
2. Add scheduler cron job
3. Configure Midtrans production keys (if ready)
4. Setup logging monitoring

### Rollback (jika diperlukan)
```bash
php artisan migrate:rollback
# This will drop ticket_reservations table
```

---

**Last Updated:** 2026-07-26
