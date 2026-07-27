<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizer_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organizer_id')->constrained('organizers')->cascadeOnDelete();
            
            // Periode payout
            $table->date('period_start');
            $table->date('period_end');
            
            // Jumlah payout
            $table->integer('transaction_count')->default(0);
            $table->decimal('gross_amount', 15, 2)->default(0);
            $table->decimal('platform_fees', 15, 2)->default(0);
            $table->decimal('net_amount', 15, 2)->default(0); // Amount yang dibayarkan ke organizer
            
            // Bank information untuk transfer
            $table->string('bank_name')->nullable();
            $table->string('account_number')->nullable();
            $table->string('account_holder')->nullable();
            
            // Status payout
            $table->enum('status', ['pending', 'processing', 'completed', 'failed', 'rejected'])->default('pending');
            $table->text('notes')->nullable();
            
            // Approval info
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('processed_at')->nullable();
            
            $table->timestamps();
            
            $table->index('organizer_id');
            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organizer_payouts');
    }
};
