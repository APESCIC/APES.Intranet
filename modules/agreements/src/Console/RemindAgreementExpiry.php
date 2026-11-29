<?php

namespace Modules\Agreements\Console;

use App\Core\Access\AccessMatrix;
use App\Core\Notifications\AlertDispatcher;
use App\Core\Notifications\NotificationCategory;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Modules\Agreements\Models\Agreement;
use Modules\Hr\HrPermissions;

class RemindAgreementExpiry extends Command
{
    protected $signature = 'agreements:remind-expiry {--days=30 : Days before expiry to remind}';

    protected $description = 'Remind the member, HR and legal when an agreement is due to expire, and flag expired rows';

    public function handle(): int
    {
        $marked = $this->markExpired();
        if ($marked > 0) {
            $this->info("Marked {$marked} agreement".($marked === 1 ? '' : 's').' as expired.');
        }

        $days = max(1, (int) $this->option('days'));
        $today = now()->startOfDay();
        $until = $today->copy()->addDays($days);

        $due = Agreement::query()
            ->with('user')
            ->whereNotNull('ends_on')
            ->whereIn('status', [Agreement::STATUS_SIGNED, Agreement::STATUS_PENDING])
            ->whereDate('ends_on', '>=', $today->toDateString())
            ->whereDate('ends_on', '<=', $until->toDateString())
            ->where(function ($query) use ($today): void {
                $query->whereNull('expiry_reminded_at')
                    ->orWhereDate('expiry_reminded_at', '<', $today->toDateString());
            })
            ->get();

        if ($due->isEmpty()) {
            $this->info('No agreements need an expiry reminder.');

            return self::SUCCESS;
        }

        $staff = $this->staffRecipients();

        foreach ($due as $agreement) {
            $recipients = $staff->values();
            if ($agreement->user !== null) {
                $recipients = $recipients->push($agreement->user)->unique('id');
            }

            $memberName = $agreement->user !== null ? $agreement->user->name : 'Unknown member';
            $endsOn = $agreement->ends_on !== null ? $agreement->ends_on->format('d M Y') : 'unknown';

            AlertDispatcher::send(
                $recipients,
                NotificationCategory::AccountSecurity,
                'Agreement renewal reminder on the APES Intranet.',
                sprintf(
                    '%s (%s) ends on %s. Open the agreements register to review.',
                    $agreement->title,
                    $memberName,
                    $endsOn,
                ),
                route('agreements.register.index'),
            );

            $agreement->forceFill(['expiry_reminded_at' => now()])->save();
        }

        $this->info("Reminded recipients about {$due->count()} agreement".($due->count() === 1 ? '' : 's').'.');

        return self::SUCCESS;
    }

    private function markExpired(): int
    {
        return Agreement::query()
            ->whereNotNull('ends_on')
            ->where('ends_on', '<', now()->toDateString())
            ->whereIn('status', [Agreement::STATUS_SIGNED, Agreement::STATUS_PENDING, Agreement::STATUS_DRAFT])
            ->update(['status' => Agreement::STATUS_EXPIRED]);
    }

    /**
     * @return Collection<int, User>
     */
    private function staffRecipients(): Collection
    {
        return User::query()
            ->permission([AccessMatrix::LEGAL_ACCESS, HrPermissions::ACCESS])
            ->get();
    }
}
