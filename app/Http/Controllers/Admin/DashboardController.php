<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // Get date range from request, default 6 months
        $startDate = $request->get('start_date') ? Carbon::parse($request->get('start_date')) : now()->subMonths(6);
        $endDate = $request->get('end_date') ? Carbon::parse($request->get('end_date')) : now();

        // 1. Menjumlahkan semua nominal total_price dari kolom Transaksi Lunas
        $totalRevenue = Transaction::whereIn('status', ['settlement', 'success'])->sum('total_price');
        
        // 2. Menghitung Berapa orang tamu yang tiketnya sudah Lunas
        $ticketsSold = Transaction::whereIn('status', ['settlement', 'success'])->count();
        
        // 3. Menghitung Jumlah Acara Mendatang yang aktif diselenggarakan
        $activeEvents = Event::where('date', '>=', now())->count();
        
        // 4. Menghitung Transaksi Ngadat (Status belum dibayar pelanggan / Expired)
        $pendingOrders = Transaction::where('status', 'pending')->count();
        
        // 5. Menyertakan 10 daftar riwayat pesanan (History) paling mutakhir di panel
        $recentTransactions = Transaction::with('event')->latest()->take(10)->get();

        // Growth Charts Data
        $userGrowth = $this->getUserGrowthData($startDate, $endDate);
        $eventGrowth = $this->getEventGrowthData($startDate, $endDate);
        $revenueGrowth = $this->getRevenueGrowthData($startDate, $endDate);
        $organiserGrowth = $this->getOrganiserGrowthData($startDate, $endDate);

        return view('admin.dashboard', compact(
            'totalRevenue', 
            'ticketsSold', 
            'activeEvents', 
            'pendingOrders', 
            'recentTransactions',
            'userGrowth',
            'eventGrowth',
            'revenueGrowth',
            'organiserGrowth',
            'startDate',
            'endDate'
        ));
    }

    /**
     * Get user growth data for chart
     */
    private function getUserGrowthData($startDate, $endDate)
    {
        $data = DB::table('users')
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->where('role', 'user')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupByRaw('DATE(created_at)')
            ->orderByRaw('DATE(created_at)')
            ->get();

        $filled = $this->fillMissingDates($data, $startDate, $endDate);

        return [
            'labels' => $filled->pluck('date')->map(fn($d) => Carbon::parse($d)->format('d M'))->toArray(),
            'data' => $filled->pluck('count')->toArray(),
            'cumulative' => $this->calculateCumulative($filled->pluck('count')->toArray()),
        ];
    }

    /**
     * Get event growth data
     */
    private function getEventGrowthData($startDate, $endDate)
    {
        $data = DB::table('events')
            ->selectRaw('DATE(created_at) as date, COUNT(*) as created')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupByRaw('DATE(created_at)')
            ->orderByRaw('DATE(created_at)')
            ->get();

        $filled = $this->fillMissingDates($data, $startDate, $endDate, 'created');

        return [
            'labels' => $filled->pluck('date')->map(fn($d) => Carbon::parse($d)->format('d M'))->toArray(),
            'data' => $filled->pluck('created')->toArray(),
        ];
    }

    /**
     * Get revenue growth data
     */
    private function getRevenueGrowthData($startDate, $endDate)
    {
        $data = DB::table('transactions')
            ->selectRaw('DATE(created_at) as date, SUM(CASE WHEN status IN ("settlement", "success") THEN total_price ELSE 0 END) as revenue')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupByRaw('DATE(created_at)')
            ->orderByRaw('DATE(created_at)')
            ->get();

        $filled = $this->fillMissingDatesWithRevenue($data, $startDate, $endDate);

        return [
            'labels' => $filled->pluck('date')->map(fn($d) => Carbon::parse($d)->format('d M'))->toArray(),
            'data' => $filled->pluck('revenue')->toArray(),
        ];
    }

    /**
     * Get organiser/penyelenggara growth data
     */
    private function getOrganiserGrowthData($startDate, $endDate)
    {
        // Check if organizers table exists
        $tableExists = DB::getSchemaBuilder()->hasTable('organizers');
        
        if ($tableExists) {
            $data = DB::table('organizers')
                ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->groupByRaw('DATE(created_at)')
                ->orderByRaw('DATE(created_at)')
                ->get();
        } else {
            // Fallback: count users with organizer role
            $data = DB::table('users')
                ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
                ->where('role', 'organizer')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->groupByRaw('DATE(created_at)')
                ->orderByRaw('DATE(created_at)')
                ->get();
        }

        $filled = $this->fillMissingDates($data, $startDate, $endDate);

        return [
            'labels' => $filled->pluck('date')->map(fn($d) => Carbon::parse($d)->format('d M'))->toArray(),
            'data' => $filled->pluck('count')->toArray(),
            'cumulative' => $this->calculateCumulative($filled->pluck('count')->toArray()),
        ];
    }

    /**
     * Fill missing dates in growth data
     */
    private function fillMissingDates($data, $startDate, $endDate, $field = 'count')
    {
        $dates = collect();
        $current = $startDate->copy();

        while ($current->lte($endDate)) {
            $dateStr = $current->format('Y-m-d');
            $existing = $data->firstWhere('date', $dateStr);

            $dates->push((object)[
                'date' => $dateStr,
                $field => $existing ? $existing->$field : 0,
            ]);

            $current->addDay();
        }

        return $dates;
    }

    /**
     * Fill missing dates for revenue data
     */
    private function fillMissingDatesWithRevenue($data, $startDate, $endDate)
    {
        $dates = collect();
        $current = $startDate->copy();

        while ($current->lte($endDate)) {
            $dateStr = $current->format('Y-m-d');
            $existing = $data->firstWhere('date', $dateStr);

            $dates->push((object)[
                'date' => $dateStr,
                'revenue' => $existing ? $existing->revenue : 0,
            ]);

            $current->addDay();
        }

        return $dates;
    }

    /**
     * Calculate cumulative values
     */
    private function calculateCumulative($data)
    {
        $cumulative = [];
        $total = 0;

        foreach ($data as $value) {
            $total += $value;
            $cumulative[] = $total;
        }

        return $cumulative;
    }
}
