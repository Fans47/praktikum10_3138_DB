# Implementation Guide - Multi-Organizer System

## 🎯 Checklist Implementasi

- [ ] Run migrations: `php artisan migrate`
- [ ] Create organizer management controllers
- [ ] Create dashboard controllers
- [ ] Create authorization policies
- [ ] Create middleware untuk organizer filtering
- [ ] Create seeder untuk dummy data
- [ ] Update existing controllers untuk multi-organizer support
- [ ] Create analytics calculation job
- [ ] Create payout processing job

---

## 📁 File Structure Reference

```
app/
├── Models/
│   ├── Organizer.php ✅ (NEW)
│   ├── OrganizerAnalytic.php ✅ (NEW)
│   ├── OrganizerPayout.php ✅ (NEW)
│   ├── User.php ✅ (UPDATED)
│   ├── Event.php ✅ (UPDATED)
│   ├── Transaction.php ✅ (UPDATED)
│   ├── Category.php
│   ├── Review.php
│   └── partners.php
│
├── Http/
│   ├── Controllers/
│   │   ├── OrganizerController.php (TODO)
│   │   ├── OrganizerDashboardController.php (TODO)
│   │   ├── OrganizerPayoutController.php (TODO)
│   │   ├── AdminDashboardController.php (TODO)
│   │   ├── EventController.php (NEEDS UPDATE)
│   │   └── TransactionController.php (NEEDS UPDATE)
│   │
│   ├── Middleware/
│   │   ├── OrganizerMiddleware.php (TODO)
│   │   ├── SuperAdminMiddleware.php (TODO)
│   │   └── OrganizerOwnerMiddleware.php (TODO)
│   │
│   └── Requests/
│       ├── StoreOrganizerRequest.php (TODO)
│       ├── UpdateOrganizerRequest.php (TODO)
│       └── UpdatePayoutRequest.php (TODO)
│
├── Policies/
│   ├── OrganizerPolicy.php (TODO)
│   ├── EventPolicy.php (UPDATE)
│   └── TransactionPolicy.php (UPDATE)
│
└── Jobs/
    ├── GenerateOrganizerAnalytics.php (TODO)
    └── ProcessOrganizerPayouts.php (TODO)

database/
├── migrations/
│   ├── 2026_08_02_000001_create_organizers_table.php ✅
│   ├── 2026_08_02_000002_modify_users_table_for_organizers.php ✅
│   ├── 2026_08_02_000003_modify_transactions_table_for_organizers.php ✅
│   ├── 2026_08_02_000004_create_organizer_analytics_table.php ✅
│   └── 2026_08_02_000005_create_organizer_payouts_table.php ✅
│
└── seeders/
    └── OrganizerSeeder.php (TODO)

routes/
└── web.php (NEEDS UPDATE)
```

---

## 💻 Example Controllers

### OrganizerController.php
```php
<?php

namespace App\Http\Controllers;

use App\Models\Organizer;
use App\Models\User;
use Illuminate\Http\Request;

class OrganizerController extends Controller
{
    /**
     * Superadmin - List all organizers
     */
    public function index()
    {
        $organizers = Organizer::with('users', 'verifiedByUser')
            ->latest()
            ->paginate(15);

        return view('admin.organizers.index', compact('organizers'));
    }

    /**
     * Superadmin - Show organizer details
     */
    public function show(Organizer $organizer)
    {
        $organizer->load('users', 'events', 'transactions', 'analytics');

        return view('admin.organizers.show', compact('organizer'));
    }

    /**
     * Superadmin - Approve organizer
     */
    public function approve(Organizer $organizer)
    {
        $this->authorize('approve', $organizer);

        $organizer->approve(auth()->user());

        return redirect()->back()->with('success', 'Organizer approved!');
    }

    /**
     * Superadmin - Suspend organizer
     */
    public function suspend(Organizer $organizer)
    {
        $this->authorize('suspend', $organizer);

        $organizer->suspend();

        return redirect()->back()->with('success', 'Organizer suspended!');
    }

    /**
     * Get organizer statistics (for dashboard)
     */
    public function getStats(Organizer $organizer)
    {
        return response()->json([
            'total_revenue' => $organizer->total_revenue,
            'total_events' => $organizer->total_events,
            'total_tickets_sold' => $organizer->total_tickets_sold,
            'active_events' => $organizer->events()->active()->count(),
            'pending_payouts' => $organizer->payouts()
                ->where('status', 'pending')
                ->sum('net_amount'),
        ]);
    }
}
```

### OrganizerDashboardController.php
```php
<?php

namespace App\Http\Controllers;

use App\Models\OrganizerAnalytic;
use Illuminate\Http\Request;

class OrganizerDashboardController extends Controller
{
    /**
     * Organizer - Dashboard
     */
    public function index()
    {
        $organizer = auth()->user()->organizer;

        // Summary statistics
        $summary = [
            'total_revenue' => $organizer->total_revenue,
            'total_events' => $organizer->total_events,
            'total_tickets' => $organizer->total_tickets_sold,
            'active_events' => $organizer->events()->active()->count(),
        ];

        // Recent transactions
        $recentTransactions = $organizer->transactions()
            ->where('status', 'completed')
            ->latest()
            ->limit(10)
            ->get();

        // Analytics for last 30 days
        $analytics = OrganizerAnalytic::where('organizer_id', $organizer->id)
            ->where('analytics_date', '>=', now()->subDays(30))
            ->orderBy('analytics_date')
            ->get();

        // Chart data
        $chartData = [
            'dates' => $analytics->pluck('analytics_date'),
            'revenue' => $analytics->pluck('net_revenue'),
            'tickets' => $analytics->pluck('tickets_sold'),
            'conversions' => $analytics->pluck('conversion_rate'),
        ];

        return view('organizer.dashboard', compact(
            'summary',
            'recentTransactions',
            'analytics',
            'chartData'
        ));
    }

    /**
     * Organizer - Revenue analytics (detailed)
     */
    public function analytics(Request $request)
    {
        $organizer = auth()->user()->organizer;

        $startDate = $request->get('start_date', now()->subMonth());
        $endDate = $request->get('end_date', now());

        $analytics = OrganizerAnalytic::where('organizer_id', $organizer->id)
            ->forPeriod($startDate, $endDate)
            ->orderBy('analytics_date')
            ->get();

        return view('organizer.analytics', [
            'analytics' => $analytics,
            'summary' => [
                'total_revenue' => $analytics->sum('net_revenue'),
                'total_fees' => $analytics->sum('platform_fees'),
                'total_gross' => $analytics->sum('gross_revenue'),
                'total_tickets' => $analytics->sum('tickets_sold'),
                'avg_conversion' => $analytics->avg('conversion_rate'),
            ]
        ]);
    }
}
```

### AdminDashboardController.php
```php
<?php

namespace App\Http\Controllers;

use App\Models\Organizer;
use App\Models\OrganizerAnalytic;
use App\Models\OrganizerPayout;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    /**
     * Superadmin - Overview dashboard
     */
    public function overview()
    {
        $summary = [
            'total_organizers' => Organizer::count(),
            'active_organizers' => Organizer::active()->count(),
            'pending_verification' => Organizer::pendingVerification()->count(),
            'total_revenue' => Organizer::sum('total_revenue'),
        ];

        // Top organizers by revenue
        $topOrganizers = Organizer::active()
            ->orderBy('total_revenue', 'desc')
            ->limit(10)
            ->get(['name', 'total_revenue', 'total_events', 'total_tickets_sold']);

        // Pending payouts
        $pendingPayouts = OrganizerPayout::where('status', 'pending')
            ->with('organizer')
            ->latest()
            ->limit(15)
            ->get();

        // Pending verification
        $pendingVerification = Organizer::pendingVerification()
            ->latest()
            ->limit(15)
            ->get();

        return view('admin.dashboard', compact(
            'summary',
            'topOrganizers',
            'pendingPayouts',
            'pendingVerification'
        ));
    }

    /**
     * Superadmin - Organizer management
     */
    public function organizers(Request $request)
    {
        $query = Organizer::query();

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        if ($search = $request->get('search')) {
            $query->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%");
        }

        $organizers = $query->latest()->paginate(15);

        return view('admin.organizers.index', compact('organizers'));
    }

    /**
     * Superadmin - Payout management
     */
    public function payouts(Request $request)
    {
        $query = OrganizerPayout::with('organizer');

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        $payouts = $query->latest()->paginate(15);

        return view('admin.payouts.index', compact('payouts'));
    }
}
```

---

## 🔐 Middleware Examples

### OrganizerMiddleware.php
Ensure user is part of an organizer

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class OrganizerMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (!auth()->check()) {
            return redirect('/login');
        }

        if (!auth()->user()->organizer_id) {
            abort(403, 'Anda harus bagian dari organizer untuk akses ini.');
        }

        return $next($request);
    }
}
```

### SuperAdminMiddleware.php
Ensure user is superadmin

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SuperAdminMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (!auth()->check() || !auth()->user()->isSuperAdmin()) {
            abort(403, 'Hanya superadmin yang bisa akses ini.');
        }

        return $next($request);
    }
}
```

---

## 🗳️ Policy Examples

### OrganizerPolicy.php
```php
<?php

namespace App\Policies;

use App\Models\Organizer;
use App\Models\User;

class OrganizerPolicy
{
    public function approve(User $user, Organizer $organizer)
    {
        return $user->isSuperAdmin();
    }

    public function suspend(User $user, Organizer $organizer)
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, Organizer $organizer)
    {
        return $user->isSuperAdmin() || 
               ($user->organizer_id === $organizer->id && $user->isOrganizerAdmin());
    }

    public function viewAnalytics(User $user, Organizer $organizer)
    {
        return $user->isSuperAdmin() || 
               ($user->organizer_id === $organizer->id && $user->isOrganizerAdmin());
    }
}
```

---

## 🗂️ Routes Examples

### routes/web.php (Tambahkan bagian ini)
```php
// Organizer routes
Route::middleware(['auth', 'organizer'])->group(function () {
    Route::get('/organizer/dashboard', [OrganizerDashboardController::class, 'index'])
        ->name('organizer.dashboard');
    Route::get('/organizer/analytics', [OrganizerDashboardController::class, 'analytics'])
        ->name('organizer.analytics');
    Route::get('/organizer/transactions', [TransactionController::class, 'organizerList'])
        ->name('organizer.transactions');
    Route::get('/organizer/payouts', [OrganizerPayoutController::class, 'index'])
        ->name('organizer.payouts');
});

// Superadmin routes
Route::middleware(['auth', 'superadmin'])->prefix('admin')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'overview'])
        ->name('admin.dashboard');
    Route::get('/organizers', [AdminDashboardController::class, 'organizers'])
        ->name('admin.organizers');
    Route::get('/organizers/{organizer}', [OrganizerController::class, 'show'])
        ->name('admin.organizers.show');
    Route::post('/organizers/{organizer}/approve', [OrganizerController::class, 'approve'])
        ->name('admin.organizers.approve');
    Route::post('/organizers/{organizer}/suspend', [OrganizerController::class, 'suspend'])
        ->name('admin.organizers.suspend');
    Route::get('/payouts', [AdminDashboardController::class, 'payouts'])
        ->name('admin.payouts');
    Route::post('/payouts/{payout}/approve', [OrganizerPayoutController::class, 'approve'])
        ->name('admin.payouts.approve');
});
```

---

## 🔄 Database Seeder

### database/seeders/OrganizerSeeder.php

```php
<?php

namespace Database\Seeders;

use App\Models\Organizer;
use App\Models\User;
use Illuminate\Database\Seeder;

class OrganizerSeeder extends Seeder
{
    public function run(): void
    {
        // Create superadmin user
        $superadmin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'role' => 'superadmin',
            'is_active' => true,
        ]);

        // Create sample organizers
        $organizers = [
            [
                'name' => 'HIMA Teknik Informatika',
                'slug' => 'hima-ti',
                'email' => 'hima.ti@university.edu',
                'phone' => '08123456789',
                'status' => 'active',
                'verified_at' => now(),
                'verified_by' => $superadmin->id,
            ],
            [
                'name' => 'UKM Olahraga',
                'slug' => 'ukm-olahraga',
                'email' => 'ukm.olahraga@university.edu',
                'phone' => '08198765432',
                'status' => 'active',
                'verified_at' => now(),
                'verified_by' => $superadmin->id,
            ],
        ];

        foreach ($organizers as $orgData) {
            $organizer = Organizer::create($orgData);

            // Create owner user
            User::create([
                'name' => "Owner - {$organizer->name}",
                'email' => "owner.{$organizer->slug}@university.edu",
                'password' => bcrypt('password'),
                'role' => 'organizer',
                'organizer_id' => $organizer->id,
                'organizer_role' => 'owner',
                'is_active' => true,
            ]);

            // Create admin users
            User::create([
                'name' => "Admin - {$organizer->name}",
                'email' => "admin.{$organizer->slug}@university.edu",
                'password' => bcrypt('password'),
                'role' => 'organizer',
                'organizer_id' => $organizer->id,
                'organizer_role' => 'admin',
                'is_active' => true,
            ]);
        }
    }
}
```

---

## 🚀 Quick Start Commands

```bash
# 1. Run migrations
php artisan migrate

# 2. Run seeder (untuk dummy data)
php artisan db:seed --class=OrganizerSeeder

# 3. Create model factories (optional)
php artisan make:factory OrganizerFactory

# 4. Create controllers
php artisan make:controller OrganizerController --model=Organizer
php artisan make:controller OrganizerDashboardController
php artisan make:controller AdminDashboardController

# 5. Create middleware
php artisan make:middleware OrganizerMiddleware
php artisan make:middleware SuperAdminMiddleware

# 6. Create policies
php artisan make:policy OrganizerPolicy --model=Organizer

# 7. Create requests
php artisan make:request StoreOrganizerRequest
php artisan make:request UpdateOrganizerRequest

# 8. Create jobs
php artisan make:job GenerateOrganizerAnalytics
php artisan make:job ProcessOrganizerPayouts
```

---

## ✅ Post-Migration Checklist

- [ ] Run `php artisan migrate`
- [ ] Create/update controllers
- [ ] Create middleware & register di `app/Http/Kernel.php`
- [ ] Create policies & register di `AuthServiceProvider`
- [ ] Update routes
- [ ] Run seeder untuk dummy data
- [ ] Test organizer registration flow
- [ ] Test event creation as organizer
- [ ] Test transaction flow with organizer tracking
- [ ] Test analytics generation
- [ ] Test payout workflow
- [ ] Test superadmin approval process
- [ ] Update views/frontend
- [ ] Setup automated jobs (analytics, payout reports)

