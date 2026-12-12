<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('operations_rota_weeks', 'archived_at')) {
            Schema::table('operations_rota_weeks', function (Blueprint $table) {
                $table->timestamp('archived_at')->nullable()->after('published_by');
                $table->foreignId('archived_by')->nullable()->after('archived_at')->constrained('users')->nullOnDelete();
                $table->string('status_before_archive', 20)->nullable()->after('archived_by');
            });
        }

        if (! Schema::hasColumn('operations_rota_weeks', 'live_site_week_key')) {
            Schema::table('operations_rota_weeks', function (Blueprint $table) {
                $table->string('live_site_week_key', 30)->nullable()->after('status_before_archive');
            });
        }

        if (Schema::hasIndex('operations_rota_weeks', 'operations_rota_weeks_site_id_week_start_unique')) {
            if (! Schema::hasIndex('operations_rota_weeks', 'operations_rota_weeks_site_id_index')) {
                Schema::table('operations_rota_weeks', function (Blueprint $table) {
                    $table->index('site_id', 'operations_rota_weeks_site_id_index');
                });
            }

            Schema::table('operations_rota_weeks', function (Blueprint $table) {
                $table->dropUnique(['site_id', 'week_start']);
            });
        }

        DB::table('operations_rota_weeks')
            ->orderBy('id')
            ->lazyById()
            ->each(function (object $row) {
                DB::table('operations_rota_weeks')
                    ->where('id', $row->id)
                    ->update([
                        'live_site_week_key' => blank($row->archived_at)
                            ? $row->site_id.'|'.$row->week_start
                            : null,
                    ]);
            });

        if (! Schema::hasIndex('operations_rota_weeks', 'operations_rota_weeks_live_site_week_key_unique')) {
            Schema::table('operations_rota_weeks', function (Blueprint $table) {
                $table->unique('live_site_week_key');
            });
        }

        if (! Schema::hasIndex('operations_rota_weeks', 'operations_rota_weeks_archived_at_index')) {
            Schema::table('operations_rota_weeks', function (Blueprint $table) {
                $table->index('archived_at');
            });
        }
    }

    public function down(): void
    {
        Schema::table('operations_rota_weeks', function (Blueprint $table) {
            $table->dropUnique(['live_site_week_key']);
            $table->dropIndex(['archived_at']);
            $table->dropColumn('live_site_week_key');
            $table->unique(['site_id', 'week_start']);
            if (Schema::hasIndex('operations_rota_weeks', 'operations_rota_weeks_site_id_index')) {
                $table->dropIndex('operations_rota_weeks_site_id_index');
            }
            $table->dropConstrainedForeignId('archived_by');
            $table->dropColumn(['archived_at', 'status_before_archive']);
        });
    }
};
