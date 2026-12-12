<?php

namespace Modules\Rota\Console;

use App\Core\Audit\AuditLogger;
use Illuminate\Console\Command;
use Modules\Rota\Models\RosterMember;

class PruneRetained extends Command
{
    protected $signature = 'rota:prune-retained {--dry-run : List what would be removed without deleting}';

    protected $description = 'Delete rota roster membership history past the configured working-time retention window';

    public function handle(AuditLogger $audit): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $years = max(1, (int) (config('intranet.retention.rota.working_time_years') ?? 2));
        $cutoff = now()->subYears($years)->startOfDay();

        $rows = RosterMember::query()
            ->whereNotNull('removed_at')
            ->where('removed_at', '<', $cutoff)
            ->with(['user', 'roster'])
            ->orderBy('id')
            ->get();

        foreach ($rows as $row) {
            $this->line("Roster member #{$row->id} user {$row->user_id} removed {$row->removed_at?->toDateTimeString()}");

            if ($dryRun) {
                continue;
            }

            $audit->record('operations.rota_roster_member_retention_deleted', $row->user, [
                'rota_roster_id' => $row->rota_roster_id,
                'rota_roster_member_id' => $row->getKey(),
                'removed_at' => $row->removed_at?->toIso8601String(),
            ]);

            $row->delete();
        }

        $this->info($dryRun ? "Would remove {$rows->count()} roster history row(s)." : "Removed {$rows->count()} roster history row(s).");

        return self::SUCCESS;
    }
}
