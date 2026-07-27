<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add workflow/status columns for admin approval. Skip if already present.
        if (! Schema::hasColumn('events', 'status')) {
            Schema::table('events', function (Blueprint $table) {
                $table->enum('status', ['draft', 'pending_approval', 'approved', 'rejected'])->default('approved')->after('poster_path');
            });
        }

        if (! Schema::hasColumn('events', 'approved_by')) {
            Schema::table('events', function (Blueprint $table) {
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete()->after('status');
            });
        }

        if (! Schema::hasColumn('events', 'approved_at')) {
            Schema::table('events', function (Blueprint $table) {
                $table->timestamp('approved_at')->nullable()->after('approved_by');
            });
        }

        if (! Schema::hasColumn('events', 'approval_notes')) {
            Schema::table('events', function (Blueprint $table) {
                $table->text('approval_notes')->nullable()->after('approved_at');
            });
        }
    }

    public function down(): void
    {
        // Only drop columns/constraints if they exist
        if (Schema::hasColumn('events', 'approval_notes') || Schema::hasColumn('events', 'approved_at') || Schema::hasColumn('events', 'approved_by') || Schema::hasColumn('events', 'status')) {
            Schema::table('events', function (Blueprint $table) {
                if (Schema::hasColumn('events', 'approval_notes')) {
                    $table->dropColumn('approval_notes');
                }
                if (Schema::hasColumn('events', 'approved_at')) {
                    $table->dropColumn('approved_at');
                }
                if (Schema::hasColumn('events', 'approved_by')) {
                    // drop foreign key then column
                    try {
                        $table->dropConstrainedForeignId('approved_by');
                    } catch (\Throwable $e) {
                        // ignore if constraint not present
                        $table->dropColumn('approved_by');
                    }
                }
                if (Schema::hasColumn('events', 'status')) {
                    $table->dropColumn('status');
                }
            });
        }
    }
};
