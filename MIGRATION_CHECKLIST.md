# Migration & Setup Checklist

## 📋 Pre-Migration Verification

Sebelum menjalankan migration, pastikan:

- [ ] Backup database: `mysqldump -u root -p p10_3138 > backup.sql`
- [ ] Backup source code: Copy `app/` dan `database/` directories
- [ ] Check git status: `git status` (pastikan semua changes ter-commit)
- [ ] Database connection aktif: Test dengan `php artisan tinker`
- [ ] Laravel version compatible: `php artisan --version` (Laravel 10+)

---

## 🚀 Step-by-Step Migration Process

### Step 1: Verify All Migration Files Exist

Check bahwa semua migration files ada:

```bash
# Navigate ke project
cd d:\laragon\www\p10_3138

# List migration files
dir database\migrations\2026_08*
```

**Expected files:**
- ✅ `2026_08_02_000001_create_organizers_table.php`
- ✅ `2026_08_02_000002_modify_users_table_for_organizers.php`
- ✅ `2026_08_02_000003_modify_transactions_table_for_organizers.php`
- ✅ `2026_08_02_000004_create_organizer_analytics_table.php`
- ✅ `2026_08_02_000005_create_organizer_payouts_table.php`

### Step 2: Verify All Model Files Exist

```bash
dir app\Models\Organizer*
dir app\Models\User.php
dir app\Models\Event.php
dir app\Models\Transaction.php
```

**Expected files:**
- ✅ `app/Models/Organizer.php` (NEW)
- ✅ `app/Models/OrganizerAnalytic.php` (NEW)
- ✅ `app/Models/OrganizerPayout.php` (NEW)
- ✅ `app/Models/User.php` (UPDATED)
- ✅ `app/Models/Event.php` (UPDATED)
- ✅ `app/Models/Transaction.php` (UPDATED)

### Step 3: Run Migration

```bash
# Display pending migrations
php artisan migrate:status

# Run migrations
php artisan migrate

# Output should show:
# Migration: 2026_08_02_000001_create_organizers_table
# Migration: 2026_08_02_000002_modify_users_table_for_organizers
# Migration: 2026_08_02_000003_modify_transactions_table_for_organizers
# Migration: 2026_08_02_000004_create_organizer_analytics_table
# Migration: 2026_08_02_000005_create_organizer_payouts_table
# Migrated successfully
```

### Step 4: Verify Database Schema

Connect ke database dan verify tables:

```bash
# Buka MySQL client
mysql -u root -p p10_3138

# Show tables
SHOW TABLES;

# Show organizers table structure
DESCRIBE organizers;

# Show users table modifications
DESCRIBE users;
```

**Expected new tables:**
- `organizers`
- `organizer_analytics`
- `organizer_payouts`

**Expected modified tables:**
- `users` (+ organizer_id, organizer_role, is_active)
- `transactions` (+ organizer_id, platform_fee, organizer_revenue, payout_status, payout_date)

### Step 5: Verify Model Relationships in Tinker

```bash
# Open Laravel Tinker
php artisan tinker

# Test Organizer model
>>> $organizer = App\Models\Organizer::create([
    'name' => 'Test HIMA',
    'slug' => 'test-hima',
    'email' => 'test@hima.edu',
    'status' => 'pending_verification'
]);

>>> $organizer->id
=> 1

# Test User-Organizer relationship
>>> $user = App\Models\User::find(1);
>>> $user->organizer
=> null (OK jika user belum assign ke organizer)

# Test Organizer relationships
>>> $org = App\Models\Organizer::find(1);
>>> $org->users
=> Collection (empty OK)
>>> $org->events
=> Collection (empty OK)

# Exit tinker
>>> exit
```

---

## ✅ Post-Migration Verification

### Test 1: Verify Tables Structure

```sql
-- Organizers table
SELECT COLUMN_NAME, DATA_TYPE, IS_NULLABLE, COLUMN_KEY 
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_NAME = 'organizers' AND TABLE_SCHEMA = 'p10_3138'
ORDER BY ORDINAL_POSITION;

-- Users modifications
SELECT COLUMN_NAME, DATA_TYPE, IS_NULLABLE, COLUMN_KEY 
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_NAME = 'users' 
AND COLUMN_NAME IN ('organizer_id', 'organizer_role', 'is_active');

-- Transactions modifications
SELECT COLUMN_NAME, DATA_TYPE, IS_NULLABLE, COLUMN_KEY 
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_NAME = 'transactions' 
AND COLUMN_NAME IN ('organizer_id', 'platform_fee', 'organizer_revenue', 'payout_status');
```

### Test 2: Verify Relationships

```bash
php artisan tinker

# Test 1: Create full organizer workflow
>>> $admin = App\Models\User::create([
    'name' => 'Super Admin',
    'email' => 'admin@test.com',
    'password' => bcrypt('password'),
    'role' => 'superadmin'
]);
=> User {name: "Super Admin", ...}

>>> $organizer = App\Models\Organizer::create([
    'name' => 'HIMA Test',
    'slug' => 'hima-test',
    'email' => 'hima@test.com',
    'status' => 'pending_verification'
]);
=> Organizer {...}

>>> $organizer->approve($admin);
=> null (atau true, tergantung implementasi)

>>> $organizer->refresh()->status
=> "active"

# Test 2: Create organizer user
>>> $org_user = App\Models\User::create([
    'name' => 'Ketua HIMA',
    'email' => 'ketua@hima.test',
    'password' => bcrypt('password'),
    'role' => 'organizer',
    'organizer_id' => $organizer->id,
    'organizer_role' => 'owner'
]);
=> User {...}

>>> $org_user->organizer
=> Organizer {id: 1, name: "HIMA Test", ...}

>>> $org_user->isSuperAdmin()
=> false

>>> $org_user->isOrganizerOwner()
=> true

# Test 3: Create event
>>> $event = App\Models\Event::create([
    'organizer_id' => $organizer->id,
    'category_id' => 1,
    'title' => 'Test Event',
    'description' => 'Test',
    'date' => now()->addMonth(),
    'location' => 'Test Location',
    'price' => 50000,
    'stock' => 100
]);
=> Event {...}

>>> $event->organizer->name
=> "HIMA Test"

# Test 4: Create transaction
>>> $transaction = App\Models\Transaction::create([
    'event_id' => $event->id,
    'organizer_id' => $organizer->id,
    'order_id' => 'ORD001',
    'customer_name' => 'John Doe',
    'customer_email' => 'john@test.com',
    'customer_phone' => '08123456789',
    'total_price' => 50000,
    'platform_fee' => 5000,
    'organizer_revenue' => 45000,
    'status' => 'completed'
]);
=> Transaction {...}

>>> $transaction->organizer->name
=> "HIMA Test"

>>> $organizer->transactions->sum('organizer_revenue')
=> 45000

# Exit tinker
>>> exit
```

### Test 3: Verify Indexes

```sql
-- Show all indexes
SHOW INDEX FROM organizers;
SHOW INDEX FROM users;
SHOW INDEX FROM transactions;
SHOW INDEX FROM organizer_analytics;
SHOW INDEX FROM organizer_payouts;

-- Verify specific indexes
SELECT COLUMN_NAME, KEY_NAME 
FROM INFORMATION_SCHEMA.STATISTICS 
WHERE TABLE_NAME = 'organizers' 
AND TABLE_SCHEMA = 'p10_3138';
```

### Test 4: Test Query Performance

```sql
-- Test 1: Get organizer with all relations
SELECT * FROM organizers 
WHERE status = 'active' 
LIMIT 1;
-- Should use index on status

-- Test 2: Get transactions for organizer
SELECT * FROM transactions 
WHERE organizer_id = 1 
AND status = 'completed'
AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
LIMIT 10;
-- Should use indexes on (organizer_id, status, created_at)

-- Test 3: Analytics query
EXPLAIN SELECT 
    DATE(analytics_date) as date,
    SUM(net_revenue) as revenue
FROM organizer_analytics
WHERE organizer_id = 1
GROUP BY DATE(analytics_date)
LIMIT 30;
-- Should use index on (organizer_id, analytics_date)
```

---

## 🔄 Rollback Instructions (If Needed)

Jika ada error atau perlu rollback:

```bash
# Rollback last batch
php artisan migrate:rollback

# Rollback specific migration
php artisan migrate:rollback --step=1

# Rollback all
php artisan migrate:reset

# Then restore from backup
# mysql -u root -p p10_3138 < backup.sql
```

---

## 📊 Database Structure Verification SQL

Run ini untuk full verification:

```sql
-- Check all tables created
SELECT TABLE_NAME 
FROM INFORMATION_SCHEMA.TABLES 
WHERE TABLE_SCHEMA = 'p10_3138'
AND TABLE_NAME IN ('organizers', 'organizer_analytics', 'organizer_payouts')
ORDER BY TABLE_NAME;

-- Check organizers columns
SELECT COUNT(*) as column_count
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_NAME = 'organizers' AND TABLE_SCHEMA = 'p10_3138';
-- Should be 16 columns

-- Check users modifications
SELECT COUNT(*) as new_user_columns
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_NAME = 'users' 
AND TABLE_SCHEMA = 'p10_3138'
AND COLUMN_NAME IN ('organizer_id', 'organizer_role', 'is_active');
-- Should be 3

-- Check transactions modifications
SELECT COUNT(*) as new_transaction_columns
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_NAME = 'transactions' 
AND TABLE_SCHEMA = 'p10_3138'
AND COLUMN_NAME IN ('organizer_id', 'platform_fee', 'organizer_revenue', 'payout_status', 'payout_date');
-- Should be 5

-- Check foreign keys
SELECT CONSTRAINT_NAME, TABLE_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME
FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = 'p10_3138'
AND REFERENCED_TABLE_NAME = 'organizers'
ORDER BY TABLE_NAME;
```

---

## 🎯 Quick Start After Migration

### 1. Create Superadmin User (jika belum ada)

```bash
php artisan tinker

>>> $admin = App\Models\User::create([
    'name' => 'Admin Utama',
    'email' => 'admin@example.com',
    'password' => bcrypt('AdminPassword123'),
    'role' => 'superadmin',
    'is_active' => true
]);

>>> $admin->id
=> 1

>>> exit
```

### 2. Create Sample Organizer

```bash
php artisan tinker

>>> $organizer = App\Models\Organizer::create([
    'name' => 'HIMA Teknik Informatika',
    'slug' => 'hima-ti',
    'email' => 'hima.ti@univ.edu',
    'phone' => '08123456789',
    'status' => 'pending_verification'
]);

>>> $admin = App\Models\User::where('role', 'superadmin')->first();

>>> $organizer->approve($admin);

>>> exit
```

### 3. Create Organizer Member

```bash
php artisan tinker

>>> $org = App\Models\Organizer::first();

>>> $ketua = App\Models\User::create([
    'name' => 'Ketua HIMA',
    'email' => 'ketua@hima.edu',
    'password' => bcrypt('KetuaPassword123'),
    'role' => 'organizer',
    'organizer_id' => $org->id,
    'organizer_role' => 'owner',
    'is_active' => true
]);

>>> $ketua->id
=> 2

>>> exit
```

---

## ⚠️ Important Reminders

1. **Backup First**: Always backup database before migration
2. **Test Locally**: Run all tests locally terlebih dahulu
3. **User Communication**: Notify users tentang downtime jika ada
4. **Monitor Logs**: Check `storage/logs/laravel.log` untuk errors
5. **Gradual Rollout**: Jika production, lakukan gradual/blue-green deployment
6. **Document Changes**: Update documentation dan README
7. **Update .env**: Jika ada env variables baru (biasanya tidak ada untuk schema migration)
8. **Clear Cache**: `php artisan cache:clear` dan `php artisan config:clear`

---

## 🆘 Troubleshooting

### Error: "Base table or view not found"

```bash
# Solution: Run migrations yang pending
php artisan migrate:status
php artisan migrate
```

### Error: "SQLSTATE[HY000]: General error: 1030 Got error"

```bash
# Solution: Check disk space dan database resources
# Run one more time atau check MySQL error log
```

### Error: "Integrity constraint violation"

```bash
# Solution: Jika ada foreign key mismatch
# Verify foreign key references
php artisan migrate:rollback
# Fix the migration
php artisan migrate
```

### Models tidak ter-load

```bash
# Solution: Clear autoloader cache
composer dumpautoload

# Restart PHP/server
php artisan cache:clear
php artisan config:clear
```

---

## 📈 Performance Baseline

Sebelum menjalankan di production, check:

```sql
-- Table size
SELECT 
    TABLE_NAME,
    ROUND(((DATA_LENGTH + INDEX_LENGTH) / 1024 / 1024), 2) AS size_mb
FROM INFORMATION_SCHEMA.TABLES
WHERE TABLE_SCHEMA = 'p10_3138'
AND TABLE_NAME IN ('organizers', 'organizer_analytics', 'organizer_payouts')
ORDER BY size_mb DESC;

-- Slowest queries (check slow query log)
SELECT query_time, sql_text FROM mysql.slow_log LIMIT 10;
```

---

## ✨ Post-Migration Todos

- [ ] Run migrations
- [ ] Verify database schema
- [ ] Test model relationships
- [ ] Create superadmin user
- [ ] Create sample organizer
- [ ] Run seeder jika ada
- [ ] Test existing features masih jalan
- [ ] Update frontend/views untuk multi-organizer
- [ ] Create organizer management pages
- [ ] Create dashboard pages
- [ ] Setup analytics jobs
- [ ] Deploy to staging
- [ ] UAT testing
- [ ] Deploy to production
- [ ] Monitor logs
- [ ] Communicate with users

