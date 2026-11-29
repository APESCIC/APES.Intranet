<?php

namespace Modules\Agreements\Console;

use App\Core\Audit\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Modules\Agreements\Models\Agreement;
use Modules\Agreements\Models\OfficialPolicyFile;

class PruneRetainedFiles extends Command
{
    protected $signature = 'agreements:prune-retained-files {--dry-run : List what would be removed without deleting}';

    protected $description = 'Delete official policy files and signed agreement artefacts past their configured retention';

    public function handle(AuditLogger $audit): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $policyDays = max(1, (int) config('agreements.retention.policy_days', 2555));
        $signedDays = max(1, (int) config('agreements.retention.signed_days', 2555));
        $disk = (string) config('agreements.uploads.disk');

        $policyCutoff = now()->subDays($policyDays);
        $signedCutoff = now()->subDays($signedDays);

        $policies = OfficialPolicyFile::query()
            ->where('created_at', '<', $policyCutoff)
            ->get();

        foreach ($policies as $policy) {
            $this->line("Policy #{$policy->id} {$policy->title} (created {$policy->created_at})");
            if ($dryRun) {
                continue;
            }

            if ($policy->disk_path !== '' && Storage::disk($disk)->exists($policy->disk_path)) {
                Storage::disk($disk)->delete($policy->disk_path);
            }

            $audit->record('agreements.policy_retention_deleted', $policy, [
                'disk_path' => $policy->disk_path,
                'retention_days' => $policyDays,
            ]);
            $policy->delete();
        }

        $agreements = Agreement::query()
            ->whereNotNull('signed_at')
            ->where('signed_at', '<', $signedCutoff)
            ->where(function ($q): void {
                $q->whereNotNull('signed_pdf_path')
                    ->orWhereNotNull('audit_evidence_path')
                    ->orWhereNotNull('signature_path');
            })
            ->get();

        foreach ($agreements as $agreement) {
            $this->line("Agreement #{$agreement->id} artefacts (signed {$agreement->signed_at})");
            if ($dryRun) {
                continue;
            }

            foreach ([$agreement->signed_pdf_path, $agreement->audit_evidence_path, $agreement->signature_path] as $path) {
                if (is_string($path) && $path !== '' && Storage::disk($disk)->exists($path)) {
                    Storage::disk($disk)->delete($path);
                }
            }

            $audit->record('agreements.signed_retention_deleted', $agreement, [
                'retention_days' => $signedDays,
            ]);

            $agreement->forceFill([
                'signed_pdf_path' => null,
                'audit_evidence_path' => null,
                'signature_path' => null,
            ])->save();
        }

        $this->info($dryRun
            ? 'Dry run complete.'
            : 'Retention prune complete.');

        return self::SUCCESS;
    }
}
