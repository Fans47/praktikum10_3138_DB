<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizer_analytics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organizer_id')->constrained('organizers')->cascadeOnDelete();
            $table->date('analytics_date'); // Tanggal analytics
            
            // Revenue metrics
            $table->integer('new_events')->default(0); // Event baru dibuat
            $table->integer('total_events_active')->default(0); // Event aktif
            $table->integer('tickets_sold')->default(0); // Tiket terjual dalam sehari
            $table->decimal('gross_revenue', 15, 2)->default(0); // Total revenue
            $table->decimal('platform_fees', 15, 2)->default(0); // Total platform fee
            $table->decimal('net_revenue', 15, 2)->default(0); // Revenue setelah fee
            
            // Engagement metrics
            $table->integer('page_views')->default(0);
            $table->integer('unique_visitors')->default(0);
            $table->decimal('conversion_rate', 5, 2)->default(0); // Persentase visitor to buyer
            
            // Transaction status
            $table->integer('successful_transactions')->default(0);
            $table->integer('failed_transactions')->default(0);
            
            $table->timestamps();
            
            $table->unique(['organizer_id', 'analytics_date']);
            $table->index('organizer_id');
            $table->index('analytics_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organizer_analytics');
    }
};
