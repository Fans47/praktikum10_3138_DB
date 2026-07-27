<?php
namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Transaction;
use App\Models\TicketReservation;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class CheckoutController extends Controller
{
    public function create(Event $event)
    {
        // Mengambil daftar kategori untuk keperluan menu footer
        $categories = \App\Models\Category::all();
        
        // Hitung available stock (considering active reservations)
        $availableStock = TicketReservation::getAvailableStock($event);

        return view('checkout.create', compact('event', 'categories', 'availableStock'));
    }

    public function store(Request $request, Event $event)
    {
        // 1. Validasi Input Kredensial Pelanggan
        $request->validate([
            'customer_name'  => 'required|string|max:255',
            'customer_email' => 'required|email|max:255',
            'customer_phone' => 'required|string|max:20',
        ]);

        // 2. Cegah Check-out Jika Tiket Habis (dengan consideration untuk reserved tickets)
        if (!TicketReservation::canReserve($event)) {
            return back()->with('error', 'Mohon maaf, tiket untuk acara ini sudah habis atau sudah di-reserve orang lain.');
        }

        try {
            // Gunakan database transaction untuk ensure atomicity
            DB::beginTransaction();

            // 3. Generate Kode TRX (Unik)
            $orderId    = 'TRX-' . time() . '-' . Str::random(5);
            $totalPrice = $event->price;
            $platformFee = 0;
            
            if ($totalPrice > 0) {
                $platformFee = 5000; // Biaya platform (dummy)
                $totalPrice += $platformFee;
            }
            
            $organizerRevenue = $event->price; // Revenue untuk organizer (sebelum biaya)

            // 4. Merekam Transaksi ke Database
            $transaction = Transaction::create([
                'event_id' => $event->id,
                'organizer_id' => $event->organizer_id, // Save organizer ref untuk analytics
                'order_id' => $orderId,
                'customer_name' => $request->customer_name,
                'customer_email' => $request->customer_email,
                'customer_phone' => $request->customer_phone,
                'total_price' => $totalPrice,
                'platform_fee' => $platformFee,
                'organizer_revenue' => $organizerRevenue,
                'status' => 'pending',
                'payout_status' => 'pending',
            ]);

            // 5. RESERVE TIKET SEKARANG (BEST PRACTICE - Hindari Race Condition)
            // Reservation berlaku 15 menit (900 detik) setelah checkout
            $reservation = TicketReservation::create([
                'event_id' => $event->id,
                'transaction_id' => $transaction->id,
                'status' => 'reserved',
                'reserved_at' => now(),
                'expires_at' => now()->addMinutes(15), // 15 menit timeout
                'notes' => "Reserved untuk {$request->customer_name} ({$request->customer_email})",
            ]);

            // 6. Bypass Midtrans untuk acara gratis
            if ($event->price == 0) {
                $transaction->update(['status' => 'success']);
                $this->confirmReservation($transaction);

                DB::commit();

                try {
                    \Illuminate\Support\Facades\Mail::to($transaction->customer_email)
                        ->send(new \App\Mail\EventTicketMail($transaction));
                } catch (\Exception $e) {
                    \Log::error('Gagal mengirim email E-Ticket untuk acara gratis: ' . $e->getMessage());
                }

                return redirect()->route('checkout.success', $transaction->order_id);
            }

            // 7. INTEGRASI SNAP MIDTRANS
            
            // Konfigurasi Kredensial Environment Midtrans
            \Midtrans\Config::$serverKey = env('MIDTRANS_SERVER_KEY');
            \Midtrans\Config::$isProduction = false; // Mode Sandbox!
            \Midtrans\Config::$isSanitized = true;
            \Midtrans\Config::$is3ds = true;

            // Susun Paket Array Data Transaksi
            $params = [
                'transaction_details' => [
                    'order_id' => $orderId,
                    'gross_amount' => $totalPrice,
                ],
                'customer_details' => [
                    'first_name' => $request->customer_name,
                    'email' => $request->customer_email,
                    'phone' => $request->customer_phone,
                ],
            ];

            try {
                // Perintah Tembak Generate Snap Token
                $snapToken = \Midtrans\Snap::getSnapToken($params);
                
                // Update rekaman kita bahwa transaksi terkait sudah memiliki id token pelunasan
                $transaction->update(['snap_token' => $snapToken]);

                DB::commit();
                
                // Redirect ke halaman antarmuka pembayaran final pelanggan
                return redirect()->route('checkout.payment', $transaction->order_id);
                
            } catch (\Exception $e) {
                DB::rollBack();
                \Log::error('Midtrans API Error: ' . $e->getMessage());
                return back()->with('error', 'Gagal memproses pembayaran jaringan: ' . $e->getMessage());
            }
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Checkout Error: ' . $e->getMessage());
            return back()->with('error', 'Terjadi kesalahan dalam proses checkout.');
        }
    }

    public function payment($order_id)
    {
        // Mengambil daftar kategori untuk keperluan menu footer
        $categories = \App\Models\Category::all();

        $transaction = Transaction::with('event')->where('order_id', $order_id)->firstOrFail();

        return view('checkout.payment', compact('transaction', 'categories'));
    }

    /**
     * SUCCESS PAGE: Called after user completes payment
     * This is the page shown when redirecting from Midtrans
     */
    public function success($order_id)
    {
        // Mengambil daftar kategori untuk keperluan menu footer
        $categories = \App\Models\Category::all();

        $transaction = Transaction::with('event')->where('order_id', $order_id)->firstOrFail();
        
        if ($transaction->event && $transaction->event->price == 0) {
            return view('checkout.success', compact('transaction', 'categories'));
        }

        // Konfigurasi Midtrans untuk mengecek status transaksi langsung ke API
        \Midtrans\Config::$serverKey = env('MIDTRANS_SERVER_KEY');
        \Midtrans\Config::$isProduction = false;
        \Midtrans\Config::$isSanitized = true;
        \Midtrans\Config::$is3ds = true;

        try {
            // Mengecek status pesanan secara mandiri (Bypass)
            $status = \Midtrans\Transaction::status($order_id);
            
            if ($status) {
                // Mengambil nilai status transaksi
                $trx_status = is_array($status) ? ($status['transaction_status'] ?? '') : ($status->transaction_status ?? '');
                
                // Jika API Midtrans mengonfirmasi bahwa transaksi telah berhasil (settlement / capture)
                if (in_array($trx_status, ['settlement', 'capture'])) {
                    // Hanya lakukan update jika status di database lokal masih 'pending' (indikasi Webhook tidak masuk)
                    if (strtolower($transaction->status) === 'pending') {
                        DB::beginTransaction();
                        try {
                            $transaction->update(['status' => 'success']);
                            
                            // CONFIRM RESERVATION dan kurangi stok
                            $this->confirmReservation($transaction);

                            DB::commit();
                            
                            try {
                                \Illuminate\Support\Facades\Mail::to($transaction->customer_email)
                                    ->send(new \App\Mail\EventTicketMail($transaction));
                            } catch (\Exception $e) {
                                \Log::error('Gagal mengirim email E-Ticket secara manual (Bypass): ' . $e->getMessage());
                            }
                        } catch (\Exception $e) {
                            DB::rollBack();
                            \Log::error('Error confirming reservation: ' . $e->getMessage());
                            return redirect()->route('home')->with('error', 'Terjadi kesalahan dalam konfirmasi pembayaran.');
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            // Jika terjadi error dari API Midtrans (transaksi tidak valid), kembalikan ke beranda
            return redirect()->route('home')->with('error', 'Transaksi tidak ditemukan atau gagal diproses oleh sistem pembayaran.');
        }

        return view('checkout.success', compact('transaction', 'categories'));
    }

    /**
     * WEBHOOK HANDLER: Called by Midtrans when payment status changes
     * This is the most reliable way to confirm payment
     */
    public function handleWebhook(Request $request)
    {
        // Set Midtrans Server Key
        \Midtrans\Config::$serverKey = env('MIDTRANS_SERVER_KEY');
        \Midtrans\Config::$isProduction = false;

        try {
            // Ambil notifikasi dari Midtrans
            $notif = new \Midtrans\Notification();
            
            $transaction_status = $notif->transaction_status;
            $order_id = $notif->order_id;
            $payment_type = $notif->payment_type;

            // Cari transaction di database
            $transaction = Transaction::where('order_id', $order_id)->first();

            if (!$transaction) {
                \Log::warning("Webhook received for non-existent transaction: {$order_id}");
                return response()->json(['status' => 'not_found'], 404);
            }

            DB::beginTransaction();
            try {
                // Handle berbagai status dari Midtrans
                if (in_array($transaction_status, ['capture', 'settlement'])) {
                    // Pembayaran berhasil
                    if (strtolower($transaction->status) !== 'success') {
                        $transaction->update(['status' => 'success']);
                        $this->confirmReservation($transaction);
                    }
                } elseif ($transaction_status === 'pending') {
                    // Masih menunggu (untuk transfer bank, dll)
                    $transaction->update(['status' => 'pending']);
                } elseif (in_array($transaction_status, ['deny', 'cancel', 'expire'])) {
                    // Pembayaran gagal/expired/dibatalkan
                    $transaction->update(['status' => $transaction_status]);
                    $this->releaseReservation($transaction, "Payment {$transaction_status}");
                }

                DB::commit();

                // Kirim email notifikasi ke customer
                try {
                    if (in_array($transaction_status, ['capture', 'settlement'])) {
                        \Illuminate\Support\Facades\Mail::to($transaction->customer_email)
                            ->send(new \App\Mail\EventTicketMail($transaction));
                    }
                } catch (\Exception $e) {
                    \Log::error('Gagal mengirim email dari webhook: ' . $e->getMessage());
                }

                return response()->json(['status' => 'success'], 200);
                
            } catch (\Exception $e) {
                DB::rollBack();
                \Log::error('Error in webhook handler: ' . $e->getMessage());
                return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
            }

        } catch (\Exception $e) {
            \Log::error('Webhook processing error: ' . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * PRIVATE METHOD: Confirm reservation dan kurangi stock
     * Called when payment is confirmed
     */
    private function confirmReservation(Transaction $transaction)
    {
        // Cari reservation untuk transaction ini
        $reservation = TicketReservation::where('transaction_id', $transaction->id)
                                       ->where('status', 'reserved')
                                       ->lockForUpdate() // Prevent race condition
                                       ->first();

        if ($reservation) {
            // Update reservation status menjadi confirmed
            $reservation->update([
                'status' => 'confirmed',
                'confirmed_at' => now(),
                'notes' => $reservation->notes . " | Pembayaran dikonfirmasi",
            ]);

            // Kurangi stock event
            if ($transaction->event && $transaction->event->stock > 0) {
                $transaction->event->decrement('stock');
            }
        } else {
            \Log::warning("No active reservation found for transaction: {$transaction->order_id}");
        }
    }

    /**
     * PRIVATE METHOD: Release reservation (return ticket to pool)
     * Called when payment fails/expired/cancelled
     */
    private function releaseReservation(Transaction $transaction, $reason = 'Manual release')
    {
        // Cari reservation untuk transaction ini
        $reservation = TicketReservation::where('transaction_id', $transaction->id)
                                       ->lockForUpdate() // Prevent race condition
                                       ->first();

        if ($reservation && in_array($reservation->status, ['reserved', 'expired'])) {
            // Update reservation status menjadi cancelled
            $reservation->update([
                'status' => 'cancelled',
                'released_at' => now(),
                'notes' => ($reservation->notes ?? '') . " | Released: {$reason}",
            ]);

            \Log::info("Ticket reservation released for transaction: {$transaction->order_id}");
        }
    }
}
