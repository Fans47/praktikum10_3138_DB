<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Transaction;
use Illuminate\Support\Facades\Auth;

class OrganizerDashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        
        // Jika user tidak terhubung ke organizer, redirect
        if (!$user->organizer_id) {
            return redirect()->route('organizer.profile')->with('error', 'Anda belum terdaftar sebagai organizer.');
        }

        $organizerId = $user->organizer_id;

        // Query transactions langsung dari organizer_id (lebih efisien)
        $totalRevenue = Transaction::where('organizer_id', $organizerId)
            ->whereIn('status', ['settlement', 'success'])
            ->sum('organizer_revenue');

        $ticketsSold = Transaction::where('organizer_id', $organizerId)
            ->whereIn('status', ['settlement', 'success'])
            ->count();

        $activeEvents = Event::where('organizer_id', $organizerId)
            ->where('date', '>=', now())
            ->count();

        $pendingOrders = Transaction::where('organizer_id', $organizerId)
            ->where('status', 'pending')
            ->count();

        $recentTransactions = Transaction::with('event')
            ->where('organizer_id', $organizerId)
            ->latest()
            ->take(5)
            ->get();

        return view('organizer.dashboard', compact('totalRevenue', 'ticketsSold', 'activeEvents', 'pendingOrders', 'recentTransactions'));
    }
}
