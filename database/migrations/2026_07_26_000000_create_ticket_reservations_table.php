<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ticket_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('transaction_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('reserved'); // reserved, confirmed, cancelled, expired
            $table->timestamp('reserved_at'); // Waktu pemesanan
            $table->timestamp('expires_at'); // Waktu kadaluarsa (default 15 menit)
            $table->timestamp('confirmed_at')->nullable(); // Waktu konfirmasi pembayaran
            $table->timestamp('released_at')->nullable(); // Waktu tiket direleased kembali
            $table->text('notes')->nullable(); // Catatan untuk debugging
            $table->timestamps();

            // Indices untuk performa query
            $table->index('event_id');
            $table->index('transaction_id');
            $table->index('status');
            $table->index('expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ticket_reservations');
    }
};
