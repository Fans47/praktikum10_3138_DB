<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            // Tambah kolom organizer_id (denormalized dari event)
            $table->foreignId('organizer_id')->nullable()->constrained('organizers')->nullOnDelete()->after('event_id');
            
            // Tambah kolom untuk tracking komisi/biaya platform
            $table->decimal('platform_fee', 15, 2)->default(0)->after('total_price');
            $table->decimal('organizer_revenue', 15, 2)->default(0)->after('platform_fee');
            
            // Status pembayaran ke organizer
            $table->enum('payout_status', ['pending', 'paid', 'failed'])->default('pending')->after('organizer_revenue');
            $table->timestamp('payout_date')->nullable();
            
            // Index untuk analytics
            $table->index('organizer_id');
            $table->index('status');
            $table->index('payout_status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('organizer_id');
            $table->dropColumn([
                'platform_fee',
                'organizer_revenue',
                'payout_status',
                'payout_date'
            ]);
            $table->dropIndex(['organizer_id', 'status', 'payout_status', 'created_at']);
        });
    }
};
