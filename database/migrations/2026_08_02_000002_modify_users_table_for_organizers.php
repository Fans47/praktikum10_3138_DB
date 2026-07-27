<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Tambah kolom organizer_id untuk menghubungkan user ke organizer
            $table->foreignId('organizer_id')->nullable()->constrained('organizers')->cascadeOnDelete()->after('role');
            
            // Tambah kolom untuk membedakan jenis user dalam organizer
            $table->enum('organizer_role', ['owner', 'admin', 'manager', 'member'])->nullable()->after('organizer_id');
            
            // Status verifikasi email
            $table->boolean('is_active')->default(true)->after('organizer_role');
            
            // Tambah index untuk performa
            $table->index('organizer_id');
            $table->index('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('organizer_id');
            $table->dropColumn(['organizer_role', 'is_active']);
            $table->dropIndex(['organizer_id', 'role']);
        });
    }
};
