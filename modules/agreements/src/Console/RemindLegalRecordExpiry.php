<?php

namespace Modules\Agreements\Console;

use App\Core\Notifications\AlertDispatcher;
use App\Core\Notifications\NotificationCategory;
use Illuminate\Console\Command;
use Modules\Agreements\Models\LegalOrganisationRecord;

class RemindLegalRecordExpiry extends Command
{
    protected $signature = 'agreements:remind-legal-expiry {--days=30 : Days before expiry to remind}';

    protected $description = 'Remind legal-register owners when a contract, MOU or data-sharing agreement is due to expire';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $today = now()->startOfDay();
        $until = $today->copy()->addDays($days);

        $due = LegalOrganisationRecord::query()
            ->with('owner')
            ->whereNotNull('ends_on')
            ->whereDate('ends_on', '>=', $today->toDateString())
            ->whereDate('ends_on', '<=', $until->toDateString())
            ->where(function ($query) use ($today): void {
                $query->whereNull('expiry_reminded_at')
                    ->orWhereDate('expiry_reminded_at', '<', $today->toDateString());
            })
            ->get();

        if ($due->isEmpty()) {
            $this->info('No legal register entries need an expiry reminder.');

            return self::SUCCESS;
        }

        $byOwner = $due->groupBy('owner_id');
        foreach ($byOwner as $records) {
            $owner = $records->first()?->owner;
            if ($owner === null) {
                continue;
            }

            AlertDispatcher::send(
                collect([$owner]),
                NotificationCategory::AccountSecurity,
                'You have a legal register expiry reminder on the APES Intranet.',
                'Open the legal register to review contracts, MOUs or data-sharing agreements that expire soon.',
                route('agreements.legal.index'),
            );

            foreach ($records as $record) {
                $record->forceFill(['expiry_reminded_at' => now()])->save();
            }
        }

        $this->info("Reminded owners about {$due->count()} legal register entr".($due->count() === 1 ? 'y' : 'ies').'.');

        return self::SUCCESS;
    }
}
