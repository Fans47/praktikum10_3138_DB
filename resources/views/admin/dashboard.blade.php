     @extends('layouts.admin')
     @section('title', 'Admin Dashboard')
     @section('page_title', 'Dashboard Ringkasan')

     @section('content')
     <!-- Stats Grid -->
     <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-10">
         <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-sm">
             <div class="w-12 h-12 bg-indigo-50 text-indigo-600 rounded-2xl flex items-center justify-center mb-4">
                 <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                     <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                         d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z">
                     </path>
                 </svg>
             </div>
             <p class="text-slate-400 text-sm font-bold uppercase mb-1">Total Pendapatan</p>
             <h3 class="text-2xl font-black">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</h3>
         </div>
         <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-sm">
             <div class="w-12 h-12 bg-green-50 text-green-600 rounded-2xl flex items-center justify-center mb-4">
                 <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                     <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                         d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z">
                     </path>
                 </svg>
             </div>
             <p class="text-slate-400 text-sm font-bold uppercase mb-1">Tiket Terjual</p>
             <h3 class="text-2xl font-black">{{ number_format($ticketsSold, 0, ',', '.') }}</h3>
         </div>
         <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-sm">
             <div class="w-12 h-12 bg-orange-50 text-orange-600 rounded-2xl flex items-center justify-center mb-4">
                 <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                     <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                         d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                 </svg>
             </div>
             <p class="text-slate-400 text-sm font-bold uppercase mb-1">Event Aktif</p>
             <h3 class="text-2xl font-black">{{ $activeEvents }} Event</h3>
         </div>
         <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-sm">
             <div class="w-12 h-12 bg-rose-50 text-rose-600 rounded-2xl flex items-center justify-center mb-4">
                 <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                     <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                         d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                 </svg>
             </div>
             <p class="text-slate-400 text-sm font-bold uppercase mb-1">Pesanan Pending</p>
             <h3 class="text-2xl font-black">{{ $pendingOrders }} Pesanan</h3>
         </div>
     </div>

     <!-- Date Range Filter -->
     <div class="mb-8 bg-white p-6 rounded-3xl border border-slate-100 shadow-sm">
         <h3 class="font-black text-lg mb-4">Filter Periode</h3>
         <form method="GET" class="flex gap-4 items-end">
             <div class="flex-1">
                 <label class="block text-sm font-bold text-slate-600 mb-2">Dari Tanggal</label>
                 <input type="date" name="start_date" value="{{ $startDate->format('Y-m-d') }}" 
                     class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-600">
             </div>
             <div class="flex-1">
                 <label class="block text-sm font-bold text-slate-600 mb-2">Sampai Tanggal</label>
                 <input type="date" name="end_date" value="{{ $endDate->format('Y-m-d') }}" 
                     class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-600">
             </div>
             <button type="submit" class="px-8 py-2 bg-indigo-600 text-white font-bold rounded-lg hover:bg-indigo-700 transition">
                 Terapkan
             </button>
         </form>
     </div>

     <!-- Growth Charts -->
     <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-10">
         <!-- User Growth Chart -->
         <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6">
             <h3 class="font-black text-lg mb-4">Pertumbuhan Pengguna</h3>
             <div style="position: relative; height: 300px;">
                 <canvas id="userGrowthChart"></canvas>
             </div>
         </div>

         <!-- Penyelenggara Growth Chart -->
         <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6">
             <h3 class="font-black text-lg mb-4">Pertumbuhan Penyelenggara Event</h3>
             <div style="position: relative; height: 300px;">
                 <canvas id="organiserGrowthChart"></canvas>
             </div>
         </div>

         <!-- Event Growth Chart -->
         <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6">
             <h3 class="font-black text-lg mb-4">Pertumbuhan Event</h3>
             <div style="position: relative; height: 300px;">
                 <canvas id="eventGrowthChart"></canvas>
             </div>
         </div>

         <!-- Revenue Growth Chart -->
         <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6">
             <h3 class="font-black text-lg mb-4">Pertumbuhan Revenue</h3>
             <div style="position: relative; height: 300px;">
                 <canvas id="revenueGrowthChart"></canvas>
             </div>
         </div>
     </div>

     <!-- Latest Sales Table -->
     <div class="bg-white rounded-3xl border border-slate-100 shadow-sm overflow-hidden">
         <div class="p-8 border-b flex justify-between items-center">
             <h3 class="font-black text-xl">Transaksi Terakhir</h3>
             <a href="{{ route('admin.transactions.index') }}" class="text-indigo-600 font-bold hover:underline">Lihat Semua</a>
         </div>
         <div class="overflow-x-auto">
             <table class="w-full text-left border-collapse">
                 <thead class="bg-slate-50 text-slate-400 uppercase text-[10px] font-black tracking-widest">
                     <tr>
                         <th class="px-8 py-4 w-1/4">Tgl Transaksi</th>
                         <th class="px-8 py-4 w-1/4">Pembeli</th>
                         <th class="px-8 py-4 w-1/4">Event</th>
                         <th class="px-8 py-4 w-[10%]">Status</th>
                         <th class="px-8 py-4 text-right">Total</th>
                     </tr>
                 </thead>
                 <tbody class="divide-y border-t">
                     @forelse($recentTransactions as $trx)
                     <tr class="hover:bg-slate-50 transition">
                         <td class="px-8 py-6 text-sm text-slate-600 max-w-xs break-all">{{ $trx->created_at->format('d M y - H:i') }}<br><span class="text-xs text-slate-400">{{ $trx->order_id }}</span></td>
                         <td class="px-8 py-6">
                             <p class="font-bold uppercase tracking-wide text-sm truncate max-w-[150px]">{{ $trx->customer_name }}</p>
                             <p class="text-xs text-slate-400 truncate max-w-[150px]">{{ $trx->customer_email }}</p>
                         </td>
                         <td class="px-8 py-6 font-medium text-slate-600 max-w-xs truncate">{{ $trx->event->title ?? '-' }}</td>
                         <td class="px-8 py-6 whitespace-nowrap">
                             @if($trx->status === 'settlement' || $trx->status === 'success')
                                 <span class="px-3 py-1 bg-green-100 text-green-700 rounded-lg text-xs font-bold uppercase">Success</span>
                             @elseif($trx->status === 'pending')
                                 <span class="px-3 py-1 bg-orange-100 text-orange-700 rounded-lg text-xs font-bold uppercase">Pending</span>
                             @else
                                 <span class="px-3 py-1 bg-rose-100 text-rose-700 rounded-lg text-xs font-bold uppercase">{{ $trx->status }}</span>
                             @endif
                         </td>
                         <td class="px-8 py-6 font-black text-indigo-600 whitespace-nowrap text-right">Rp {{ number_format($trx->total_price, 0, ',', '.') }}</td>
                     </tr>
                     @empty
                     <tr>
                         <td colspan="5" class="px-8 py-10 text-center text-slate-500">Belum ada transaksi</td>
                     </tr>
                     @endforelse
                 </tbody>
             </table>
         </div>
     </div>
     @endsection

     @push('scripts')
     <script defer>
         // Chart.js is already imported in resources/js/app.js and available as window.Chart
         const chartColor = {
             primary: '#4f46e5',
             success: '#10b981',
             warning: '#f59e0b',
             danger: '#ef4444',
             info: '#06b6d4',
             light: 'rgba(71, 85, 105, 0.1)',
             lightSuccess: 'rgba(16, 185, 129, 0.1)',
             lightWarning: 'rgba(245, 158, 11, 0.1)',
             lightDanger: 'rgba(239, 68, 68, 0.1)',
             lightInfo: 'rgba(6, 182, 212, 0.1)'
         };

         const commonOptions = {
             responsive: true,
             maintainAspectRatio: false,
             plugins: {
                 legend: {
                     display: true,
                     position: 'top',
                     labels: {
                         font: { size: 12, weight: 'bold' }
                     }
                 }
             },
             scales: {
                 y: {
                     beginAtZero: true,
                     ticks: {
                         callback: function(value) {
                             return value.toLocaleString('id-ID');
                         },
                         font: { size: 11 }
                     }
                 }
             }
         };

         // User Growth Chart
         const userGrowthData = @json($userGrowth);
         new Chart(document.getElementById('userGrowthChart'), {
             type: 'line',
             data: {
                 labels: userGrowthData.labels,
                 datasets: [
                     {
                         label: 'User Baru',
                         data: userGrowthData.data,
                         borderColor: chartColor.primary,
                         backgroundColor: chartColor.light,
                         borderWidth: 2,
                         fill: true,
                         tension: 0.3,
                         pointRadius: 3,
                         pointBackgroundColor: chartColor.primary
                     },
                     {
                         label: 'Kumulatif',
                         data: userGrowthData.cumulative,
                         borderColor: chartColor.danger,
                         borderDash: [5, 5],
                         borderWidth: 2,
                         fill: false,
                         yAxisID: 'y1',
                         pointRadius: 2,
                         pointBackgroundColor: chartColor.danger
                     }
                 ]
             },
             options: {
                 ...commonOptions,
                 scales: {
                     ...commonOptions.scales,
                     y1: {
                         type: 'linear',
                         display: true,
                         position: 'right',
                         ticks: {
                             callback: function(value) {
                                 return value.toLocaleString('id-ID');
                             }
                         }
                     }
                 }
             }
         });

         // Penyelenggara Growth Chart
         const organiserGrowthData = @json($organiserGrowth);
         new Chart(document.getElementById('organiserGrowthChart'), {
             type: 'bar',
             data: {
                 labels: organiserGrowthData.labels,
                 datasets: [
                     {
                         label: 'Penyelenggara Baru',
                         data: organiserGrowthData.data,
                         backgroundColor: chartColor.success,
                         borderColor: chartColor.success,
                         borderWidth: 1
                     },
                     {
                         label: 'Kumulatif',
                         data: organiserGrowthData.cumulative,
                         type: 'line',
                         borderColor: chartColor.info,
                         backgroundColor: 'transparent',
                         borderWidth: 2,
                         pointRadius: 3,
                         pointBackgroundColor: chartColor.info
                     }
                 ]
             },
             options: commonOptions
         });

         // Event Growth Chart
         const eventGrowthData = @json($eventGrowth);
         new Chart(document.getElementById('eventGrowthChart'), {
             type: 'bar',
             data: {
                 labels: eventGrowthData.labels,
                 datasets: [{
                     label: 'Event Baru',
                     data: eventGrowthData.data,
                     backgroundColor: chartColor.warning,
                     borderColor: chartColor.warning,
                     borderWidth: 1
                 }]
             },
             options: commonOptions
         });

         // Revenue Growth Chart
         const revenueGrowthData = @json($revenueGrowth);
         new Chart(document.getElementById('revenueGrowthChart'), {
             type: 'line',
             data: {
                 labels: revenueGrowthData.labels,
                 datasets: [{
                     label: 'Revenue',
                     data: revenueGrowthData.data,
                     borderColor: chartColor.primary,
                     backgroundColor: chartColor.light,
                     borderWidth: 2,
                     fill: true,
                     tension: 0.3,
                     pointRadius: 3,
                     pointBackgroundColor: chartColor.primary
                 }]
             },
             options: {
                 ...commonOptions,
                 scales: {
                     y: {
                         ...commonOptions.scales.y,
                         ticks: {
                             callback: function(value) {
                                 return 'Rp ' + (value / 1000000).toFixed(1) + 'M';
                             }
                         }
                     }
                 }
             }
         });
     </script>
     @endpush
