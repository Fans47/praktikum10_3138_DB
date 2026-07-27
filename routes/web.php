<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\Organizer\AuthController as OrganizerAuthController;
use App\Http\Controllers\OrganizerDashboardController;
use App\Http\Controllers\OrganizerEventController;
use App\Http\Controllers\OrganizerProfileController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EventController as EventAdminController;
use App\Http\Controllers\Admin\TransactionController;

// User routes
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');
Route::get('/checkout/{event}', [CheckoutController::class, 'create'])->name('checkout.create');
Route::post('/checkout/{event}', [CheckoutController::class, 'store'])->name('checkout.store');
// Convenience route: allow accessing a generic checkout page at /checkout
Route::get('/checkout', [App\Http\Controllers\EventController::class, 'checkout'])->name('checkout.index');
Route::get('/my-ticket', [EventController::class, 'ticket'])->name('ticket');
Route::get('/reviews/{order_id}', [ReviewController::class, 'showForm'])->name('reviews.show');
Route::post('/reviews/{order_id}', [ReviewController::class, 'store'])->name('reviews.store');
Route::get('/organizers/{slug}', [OrganizerProfileController::class, 'show'])->name('organizers.show');

Route::prefix('organizer')->name('organizer.')->group(function () {
    Route::get('register', [\App\Http\Controllers\OrganizerRegistrationController::class, 'showRegister'])->name('register');
    Route::post('register', [\App\Http\Controllers\OrganizerRegistrationController::class, 'register'])->name('register.post');
    Route::get('login', [OrganizerAuthController::class, 'showLogin'])->name('login');
    Route::post('login', [OrganizerAuthController::class, 'login'])->name('login.post');

    Route::middleware(['auth', 'organizer'])->group(function () {
        Route::get('dashboard', [OrganizerDashboardController::class, 'index'])->name('dashboard');
        Route::resource('events', OrganizerEventController::class);
        Route::post('logout', [OrganizerAuthController::class, 'logout'])->name('logout');
    });
});

Route::get('/login', function () {
    return redirect()->route('admin.login');
})->name('login');

Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('auth.google');
Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.post');
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::resource('events', EventAdminController::class);
        // Approve / reject organizer-submitted events
        Route::post('events/{event}/approve', [EventAdminController::class, 'approve'])->name('events.approve');
        Route::post('events/{event}/reject', [EventAdminController::class, 'reject'])->name('events.reject');
        Route::resource('categories', CategoryController::class)->except(['show']);
        // Organizer management
        Route::get('organizers', [\App\Http\Controllers\Admin\OrganizerController::class, 'index'])->name('organizers.index');
        Route::post('organizers/{organizer}/approve', [\App\Http\Controllers\Admin\OrganizerController::class, 'approve'])->name('organizers.approve');
        Route::post('organizers/{organizer}/reject', [\App\Http\Controllers\Admin\OrganizerController::class, 'reject'])->name('organizers.reject');
        Route::get('transactions', [TransactionController::class, 'index'])->name('transactions.index');
    });
});

Route::resource('partners', PartnerController::class)->except(['show']);
Route::get('/payment/{order_id}', [\App\Http\Controllers\CheckoutController::class, 'payment'])->name('checkout.payment');
Route::get('/success/{order_id}', [\App\Http\Controllers\CheckoutController::class, 'success'])->name('checkout.success');

// Webhook untuk Midtrans (CSRF exemption diperlukan - sudah dikonfigurasi di bootstrap/app.php)
Route::post('/midtrans/callback', [CheckoutController::class, 'handleWebhook'])->name('midtrans.webhook');
Route::post('/midtrans/callback', [\App\Http\Controllers\MidtransWebhookController::class, 'handle']);