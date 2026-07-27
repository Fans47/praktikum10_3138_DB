<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Change events.organizer_id foreign key from users to organizers table
     */
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            // Drop foreign key yang referensi users
            $table->dropForeign(['organizer_id']);
            
            // Add foreign key yang referensi organizers
            $table->foreignId('organizer_id')
                ->nullable()
                ->change()
                ->constrained('organizers')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            // Drop foreign key yang referensi organizers
            $table->dropForeign(['organizer_id']);
            
            // Restore foreign key yang referensi users
            $table->foreignId('organizer_id')
                ->nullable()
                ->change()
                ->constrained('users')
                ->cascadeOnDelete();
        });
    }
};
