<?php

namespace App\Console\Commands;

use App\Models\TicketReservation;
use App\Models\Transaction;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReleaseExpiredReservations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tickets:release-expired {--force : Force release tanpa dry-run}';

    /**
     * The description of the console command.
     *
     * @var string
     */
    protected $description = 'Release tiket yang reservation-nya sudah expired (15 menit tanpa pembayaran)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🔄 Memulai proses release expired ticket reservations...');

        try {
            DB::beginTransaction();

            // Query untuk find all expired reservations
            $expiredReservations = TicketReservation::where('status', 'reserved')
                                                     ->where('expires_at', '<=', now())
                                                     ->lockForUpdate()
                                                     ->get();

            $count = $expiredReservations->count();
            
            if ($count === 0) {
                $this->info('✅ Tidak ada expired reservations.');
                DB::commit();
                return Command::SUCCESS;
            }

            $this->info("📋 Ditemukan {$count} expired reservations");

            $released = 0;
            $failed = 0;

            foreach ($expiredReservations as $reservation) {
                try {
                    // Update reservation status
                    $reservation->update([
                        'status' => 'expired',
                        'released_at' => now(),
                        'notes' => ($reservation->notes ?? '') . ' | Auto-released due to expiry',
                    ]);

                    // Cari transaction untuk logging
                    $transaction = $reservation->transaction;
                    
                    if ($transaction) {
                        // Update transaction status jika masih pending
                        if (strtolower($transaction->status) === 'pending') {
                            $transaction->update(['status' => 'expired']);
                        }
                    }

                    $released++;
                    $transactionOrderId = $transaction ? $transaction->order_id : 'N/A';
                    $this->line("  ✓ Released: Reservation ID {$reservation->id} (Transaction: {$transactionOrderId})");
                    
                } catch (\Exception $e) {
                    $failed++;
                    $this->error("  ✗ Error releasing reservation ID {$reservation->id}: " . $e->getMessage());
                }
            }

            DB::commit();

            // Summary
            $this->info('');
            $this->info('📊 SUMMARY:');
            $this->line("   Released: {$released}");
            $this->line("   Failed: {$failed}");
            $this->line("   Total Processed: {$count}");
            $this->info('');
            $this->info('✅ Proses selesai!');

            return Command::SUCCESS;

        } catch (\Exception $e) {
            DB::rollBack();
            $this->error('❌ Error: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
