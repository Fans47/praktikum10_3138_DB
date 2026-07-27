# Database Schema Modifikasi - Multi-Organizer dengan Analytics

## 📋 Ringkasan

Skema database telah dimodifikasi untuk mendukung:
- **Kepanitiaan/HIMA** dapat membuat akun dan mengelola acara sendiri
- **Analytics Dashboard** untuk melihat pendapatan per organizer
- **Superadmin Dashboard** untuk mengawasi semua penyelenggara

---

## 🗂️ Tabel Baru & Modifikasi

### 1. **Tabel: `organizers`** (Baru)
Menyimpan profil Kepanitiaan/HIMA

| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| `id` | BIGINT | Primary Key |
| `name` | VARCHAR | Nama unik HIMA |
| `slug` | VARCHAR | URL-friendly name |
| `description` | TEXT | Deskripsi HIMA |
| `logo_path` | VARCHAR | Path logo HIMA |
| `email` | VARCHAR | Email kontak HIMA |
| `phone` | VARCHAR | Nomor telepon |
| `address` | VARCHAR | Alamat kantor |
| `total_revenue` | DECIMAL(15,2) | Total pendapatan |
| `total_events` | INT | Total acara dibuat |
| `total_tickets_sold` | INT | Total tiket terjual |
| `status` | ENUM | `pending_verification` \| `active` \| `inactive` \| `suspended` |
| `verified_at` | TIMESTAMP | Waktu approval |
| `verified_by` | BIGINT FK | User superadmin yang approve |
| `created_at` | TIMESTAMP | Tanggal registrasi |
| `updated_at` | TIMESTAMP | Tanggal update |

**Indexes:** `status`, `created_at`

---

### 2. **Tabel: `users`** (Modifikasi)
Menambah kolom untuk relasi organizer

| Kolom Baru | Tipe | Keterangan |
|-----------|------|-----------|
| `organizer_id` | BIGINT FK | Foreign key ke `organizers` |
| `organizer_role` | ENUM | `owner` \| `admin` \| `manager` \| `member` |
| `is_active` | BOOLEAN | Status user aktif/nonaktif |

**Penjelasan:**
- User dengan `role = 'organizer'` adalah perwakilan dari organizer
- `organizer_role` menentukan level akses mereka dalam organizer
- `organizer_id` null jika user adalah superadmin atau regular user

---

### 3. **Tabel: `events`** (Modifikasi)
Kolom `organizer_id` sudah ada (relasi ke users, sekarang juga ke organizers)

| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| `organizer_id` | BIGINT FK | Foreign key ke `organizers` |

---

### 4. **Tabel: `transactions`** (Modifikasi)
Menambah tracking revenue per organizer

| Kolom Baru | Tipe | Keterangan |
|-----------|------|-----------|
| `organizer_id` | BIGINT FK | Denormalized dari event |
| `platform_fee` | DECIMAL(15,2) | Biaya platform (misal: 10% dari harga) |
| `organizer_revenue` | DECIMAL(15,2) | Revenue bersih untuk organizer |
| `payout_status` | ENUM | `pending` \| `paid` \| `failed` |
| `payout_date` | TIMESTAMP | Tanggal pembayaran ke organizer |

**Contoh Kalkulasi:**
```
Total Price: Rp 100.000
Platform Fee (10%): Rp 10.000
Organizer Revenue: Rp 90.000
```

**Indexes:** `organizer_id`, `status`, `payout_status`, `created_at`

---

### 5. **Tabel: `organizer_analytics`** (Baru)
Analytics harian untuk dashboard organizer

| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| `id` | BIGINT | Primary Key |
| `organizer_id` | BIGINT FK | Foreign key ke `organizers` |
| `analytics_date` | DATE | Tanggal data |
| `new_events` | INT | Event baru dibuat hari ini |
| `total_events_active` | INT | Event aktif saat ini |
| `tickets_sold` | INT | Tiket terjual hari ini |
| `gross_revenue` | DECIMAL(15,2) | Total pendapatan kotor |
| `platform_fees` | DECIMAL(15,2) | Total biaya platform |
| `net_revenue` | DECIMAL(15,2) | Pendapatan bersih |
| `page_views` | INT | Jumlah page views |
| `unique_visitors` | INT | Unique visitors |
| `conversion_rate` | DECIMAL(5,2) | % visitor menjadi pembeli |
| `successful_transactions` | INT | Transaksi sukses |
| `failed_transactions` | INT | Transaksi gagal |

**Unique Key:** `(organizer_id, analytics_date)` - satu record per organizer per hari

---

### 6. **Tabel: `organizer_payouts`** (Baru)
Tracking pembayaran ke organizer

| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| `id` | BIGINT | Primary Key |
| `organizer_id` | BIGINT FK | Foreign key ke `organizers` |
| `period_start` | DATE | Tanggal mulai periode |
| `period_end` | DATE | Tanggal akhir periode |
| `transaction_count` | INT | Jumlah transaksi dalam periode |
| `gross_amount` | DECIMAL(15,2) | Total revenue kotor |
| `platform_fees` | DECIMAL(15,2) | Total platform fees |
| `net_amount` | DECIMAL(15,2) | Amount yang dibayar ke organizer |
| `bank_name` | VARCHAR | Nama bank penerima |
| `account_number` | VARCHAR | Nomor rekening |
| `account_holder` | VARCHAR | Nama pemegang rekening |
| `status` | ENUM | `pending` \| `processing` \| `completed` \| `failed` \| `rejected` |
| `notes` | TEXT | Catatan tambahan |
| `approved_by` | BIGINT FK | User superadmin yang approve |
| `approved_at` | TIMESTAMP | Waktu approval |
| `processed_at` | TIMESTAMP | Waktu processing selesai |

---

## 👥 Role & Permission Structure

### User Roles
```
1. SUPERADMIN
   ├─ Buat/kelola organizer
   ├─ Approve pendaftaran organizer
   ├─ Lihat analytics semua organizer
   ├─ Approve/reject pembayaran
   └─ Suspend organizer

2. ORGANIZER (User dengan role='organizer' + organizer_id)
   ├─ Organizer Owner (organizer_role='owner')
   │  ├─ Buat/edit/delete event
   │  ├─ Kelola member organizer
   │  ├─ Lihat analytics organizer
   │  └─ Request payout
   │
   ├─ Organizer Admin (organizer_role='admin')
   │  ├─ Buat/edit/delete event
   │  ├─ Lihat analytics organizer
   │  └─ Request payout (?)
   │
   ├─ Organizer Manager (organizer_role='manager')
   │  ├─ Edit event yang ada
   │  ├─ Lihat analytics
   │  └─ Lihat transaction logs
   │
   └─ Organizer Member (organizer_role='member')
      ├─ Lihat event organizer
      └─ Lihat analytics (read-only)

3. USER (Regular User)
   ├─ Beli tiket
   ├─ Lihat event
   └─ Tulis review
```

---

## 📊 Data Flow untuk Revenue Tracking

### 1. **Event Created**
```
User (Organizer) → Create Event → Event dibuat dengan organizer_id
```

### 2. **Ticket Sold**
```
User (Buyer) → Checkout Event
↓
Midtrans Payment
↓
Transaction Created:
  - event_id = event yang dibeli
  - organizer_id = dari event.organizer_id
  - total_price = harga tiket
  - platform_fee = 10% dari total_price
  - organizer_revenue = total_price - platform_fee
  - status = completed
  - payout_status = pending
↓
Update Organizer:
  - total_revenue += organizer_revenue
  - total_tickets_sold += 1
```

### 3. **Daily Analytics**
```
Setiap malam (Scheduled Job):
  For each Organizer:
    - Query transactions hari ini
    - Calculate metrics (revenue, tickets_sold, etc)
    - Create/Update OrganizerAnalytic record
```

### 4. **Monthly Payout**
```
Superadmin:
  1. Generate payout report per organizer
     (Aggregate dari transactions dengan payout_status='pending')
  
  2. Create OrganizerPayout record:
     - net_amount = sum(organizer_revenue)
     - platform_fees = sum(platform_fee)
     - gross_amount = net_amount + platform_fees
  
  3. Review & approve payout
  
  4. Mark transactions as paid:
     - payout_status = paid
     - payout_date = now()
```

---

## 🔄 Migration Steps

### Step 1: Run Migrations
```bash
php artisan migrate
```

Urutan otomatis berdasarkan timestamp:
1. `2026_08_02_000001_create_organizers_table.php`
2. `2026_08_02_000002_modify_users_table_for_organizers.php`
3. `2026_08_02_000003_modify_transactions_table_for_organizers.php`
4. `2026_08_02_000004_create_organizer_analytics_table.php`
5. `2026_08_02_000005_create_organizer_payouts_table.php`

### Step 2: Update Models (Sudah Dilakukan)
- `Organizer.php` (Baru)
- `OrganizerAnalytic.php` (Baru)
- `OrganizerPayout.php` (Baru)
- `User.php` (Updated)
- `Event.php` (Updated)
- `Transaction.php` (Updated)

### Step 3: Seed Data (Optional)
```php
// Buat organizer dummy
$organizer = Organizer::create([
    'name' => 'HIMA Teknik Informatika',
    'slug' => 'hima-ti',
    'email' => 'hima.ti@university.edu',
    'status' => 'active',
    'verified_at' => now(),
]);

// Buat user organizer owner
$user = User::create([
    'name' => 'Ketua HIMA',
    'email' => 'ketua@hima.edu',
    'password' => bcrypt('password'),
    'role' => 'organizer',
    'organizer_id' => $organizer->id,
    'organizer_role' => 'owner',
    'is_active' => true,
]);
```

---

## 📱 Usage Examples

### 1. Dashboard Organizer - List Events & Revenue
```php
$organizer = auth()->user()->organizer;

$events = $organizer->events()->latest()->paginate();
$totalRevenue = $organizer->total_revenue;
$totalTicketsSold = $organizer->total_tickets_sold;

// Get recent transactions
$recentTransactions = $organizer->transactions()
    ->completed()
    ->latest()
    ->paginate();
```

### 2. Analytics - Get Monthly Revenue
```php
$analytics = OrganizerAnalytic::where('organizer_id', $organizerId)
    ->forPeriod('2026-07-01', '2026-07-31')
    ->get();

$totalRevenue = $analytics->sum('net_revenue');
$totalTickets = $analytics->sum('tickets_sold');
$avgConversionRate = $analytics->avg('conversion_rate');
```

### 3. Superadmin - Monitor All Organizers
```php
// Pending verification
$pendingOrganizers = Organizer::pendingVerification()->get();

// Active organizers
$activeOrganizers = Organizer::active()->get();

// Revenue report
$revenueReport = Organizer::active()
    ->orderBy('total_revenue', 'desc')
    ->get(['name', 'total_revenue', 'total_events', 'total_tickets_sold']);
```

### 4. Approve Organizer
```php
$organizer = Organizer::find($id);
$organizer->approve(auth()->user()); // auth()->user() adalah superadmin

// Or use method
// $organizer->update([
//     'status' => 'active',
//     'verified_at' => now(),
//     'verified_by' => auth()->id(),
// ]);
```

### 5. Suspend Organizer
```php
$organizer = Organizer::find($id);
$organizer->suspend('Melanggar T&C');
```

### 6. Process Payout
```php
// Create payout record
$payout = OrganizerPayout::create([
    'organizer_id' => $organizer->id,
    'period_start' => '2026-07-01',
    'period_end' => '2026-07-31',
    'net_amount' => $totalRevenue,
    'gross_amount' => $totalGross,
]);

// Superadmin approve
$payout->approve(auth()->user(), 'Approved for July');

// After manual transfer (via bank)
$payout->markAsCompleted();

// Update transactions
Transaction::byOrganizer($organizer->id)
    ->pendingPayout()
    ->update([
        'payout_status' => 'paid',
        'payout_date' => now(),
    ]);
```

---

## 🔐 Important Security Notes

1. **Organizer Isolation**: Query harus always filter by `organizer_id` untuk organizer users
   ```php
   // WRONG - Organizer bisa lihat event organizer lain
   $events = Event::all();
   
   // CORRECT
   $events = auth()->user()->organizer->events;
   ```

2. **Revenue Calculation**: Hanya Transaction dengan `status='completed'` yang dihitung
   ```php
   $revenue = $organizer->transactions()
       ->where('status', 'completed')
       ->sum('organizer_revenue');
   ```

3. **Payout Authorization**: Hanya superadmin yang bisa approve/reject payout

4. **Verification**: Organizer baru harus `verified_at` oleh superadmin sebelum bisa buat event

---

## 🚀 Next Steps

1. **Create Controllers**:
   - `OrganizerController` - Manage organizer
   - `OrganizerDashboardController` - Analytics dashboard
   - `OrganizerPayoutController` - Manage payouts
   - `AdminDashboardController` - Superadmin monitoring

2. **Create Views/API**:
   - Organizer registration form
   - Organizer dashboard
   - Revenue analytics charts
   - Payout management interface
   - Superadmin verification queue

3. **Create Jobs/Commands**:
   - `GenerateOrganizerAnalytics` - Calculate daily analytics
   - `GeneratePayoutReport` - Monthly payout generation
   - `SuspendInactiveOrganizers` - Auto suspend if violations

4. **Create Tests**:
   - OrganizerAuthorization tests
   - Revenue calculation tests
   - Payout workflow tests

---

## 📌 Field Definitions Quick Reference

| Istilah | Definisi |
|---------|----------|
| **Gross Revenue** | Total harga tiket tanpa potongan |
| **Platform Fee** | Komisi platform (biasanya % dari gross) |
| **Net Revenue** | Gross - Platform Fee (yang diterima organizer) |
| **Payout** | Transfer uang net_revenue ke rekening organizer |
| **Analytics** | Data statistik harian (tickets_sold, revenue, conversions, dll) |
| **Verified** | Organizer sudah di-approve oleh superadmin |

---

Generated on: 2026-07-26
Version: 1.0
