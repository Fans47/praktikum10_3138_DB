<?php

namespace App\Console\Commands;

use App\Models\TicketReservation;
use App\Models\Event;
use Illuminate\Console\Command;

class MonitorReservations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tickets:monitor {event_id? : Event ID untuk monitoring}';

    /**
     * The description of the console command.
     *
     * @var string
     */
    protected $description = 'Monitor status reservations untuk event tertentu atau semua event';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('📊 MONITORING TICKET RESERVATIONS');
        $this->line('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');

        $eventId = $this->argument('event_id');

        if ($eventId) {
            $this->monitorEvent($eventId);
        } else {
            $this->monitorAllEvents();
        }

        $this->line('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
        $this->info('✅ Monitoring selesai!');
    }

    /**
     * Monitor single event
     */
    private function monitorEvent($eventId)
    {
        $event = Event::find($eventId);

        if (!$event) {
            $this->error("Event dengan ID {$eventId} tidak ditemukan!");
            return;
        }

        $this->line('');
        $this->info("📌 Event: {$event->title}");
        $this->line("   ID: {$event->id}");
        $this->line("   Total Stock: {$event->stock}");

        $this->displayReservationStats($event);
    }

    /**
     * Monitor all events
     */
    private function monitorAllEvents()
    {
        $events = Event::with('category')->get();

        if ($events->isEmpty()) {
            $this->warn('Tidak ada event ditemukan.');
            return;
        }

        foreach ($events as $event) {
            $this->line('');
            $this->info("📌 {$event->title} (ID: {$event->id})");
            $this->displayReservationStats($event);
        }
    }

    /**
     * Display reservation statistics
     */
    private function displayReservationStats(Event $event)
    {
        $activeReservations = TicketReservation::byEvent($event->id)->active()->count();
        $confirmedReservations = TicketReservation::byEvent($event->id)->confirmed()->count();
        $expiredReservations = TicketReservation::byEvent($event->id)->expired()->count();
        $availableStock = TicketReservation::getAvailableStock($event);

        $this->line("   Total Stock: {$event->stock}");
        $this->line("   Active Reservations (reserved, not expired): {$activeReservations}");
        $this->line("   Confirmed Reservations (paid): {$confirmedReservations}");
        $this->line("   Expired Reservations: {$expiredReservations}");
        $this->line("   <fg=green>Available for Purchase: {$availableStock}</>");

        // Show detail active reservations
        if ($activeReservations > 0) {
            $this->line('   📋 Active Reservations:');
            $reservations = TicketReservation::byEvent($event->id)
                                             ->active()
                                             ->with('transaction')
                                             ->orderBy('expires_at')
                                             ->get();

            foreach ($reservations as $reservation) {
                $minutesLeft = $reservation->expires_at->diffInMinutes(now());
                $status = $minutesLeft > 0 ? "<fg=blue>{$minutesLeft} min left</>" : '<fg=red>EXPIRED</>';
                $customer = $reservation->transaction?->customer_name ?? 'N/A';
                $this->line("      - TRX: {$reservation->transaction->order_id} | {$customer} | {$status}");
            }
        }

        if ($expiredReservations > 0) {
            $this->line("   ⏰ Expired Reservations: {$expiredReservations}");
        }
    }
}
