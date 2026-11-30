<?php

namespace Modules\Hiring\Services;

use App\Core\Access\RoleName;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Modules\Agreements\Models\Agreement;
use Modules\Agreements\Models\AgreementTemplateVersion;
use Modules\Agreements\Services\AgreementSigningService;
use Modules\Hiring\Models\Application;
use Modules\Hiring\Models\Candidate;
use Modules\Hiring\Models\Vacancy;
use Modules\Hr\Models\ChecklistTemplate;
use Modules\Hr\Models\MemberChecklist;
use Modules\Hr\Services\ChecklistService;
use RuntimeException;

final class HireHandoverResult
{
    public function __construct(
        public readonly User $member,
        public readonly MemberChecklist $checklist,
        public readonly ?Agreement $agreement,
        public readonly ?string $agreementSkipReason,
    ) {}
}

final class HiringService
{
    public function __construct(
        private readonly PipelineService $pipeline,
        private readonly ChecklistService $checklists,
        private readonly AgreementSigningService $agreements,
    ) {}

    public function acceptOffer(Application $application, User $actor): HireHandoverResult
    {
        $application->loadMissing(['vacancy', 'candidate']);

        if ($application->stage !== Application::STAGE_OFFER) {
            throw new RuntimeException('Only applications at the offer stage can be accepted.');
        }

        $vacancy = $application->vacancy;
        $candidate = $application->candidate;
        if ($vacancy === null || $candidate === null) {
            throw new RuntimeException('Application is missing vacancy or candidate.');
        }

        $memberType = $this->memberTypeForVacancy($vacancy);
        $member = $this->resolveMemberForCandidate($candidate, $vacancy);

        return DB::transaction(function () use ($application, $actor, $member, $memberType): HireHandoverResult {
            $this->pipeline->moveStage($application, Application::STAGE_OFFER_ACCEPTED, $actor, 'Offer accepted — onboarding started.');

            $checklist = $this->checklists->start(
                $member,
                ChecklistTemplate::KIND_ONBOARDING,
                $memberType,
                $actor,
            );

            $version = $this->latestPublishedAgreementVersion($memberType);
            $agreement = null;
            $skipReason = null;

            if ($version instanceof AgreementTemplateVersion) {
                $agreement = $this->agreements->sendForSigning($actor, $member, $version);
            } else {
                $skipReason = 'No published agreement template for '.$memberType.' — onboarding checklist started without a signing request.';
            }

            return new HireHandoverResult($member, $checklist, $agreement, $skipReason);
        });
    }

    private function memberTypeForVacancy(Vacancy $vacancy): string
    {
        return match ($vacancy->role_type) {
            Vacancy::ROLE_STAFF, Vacancy::ROLE_VOLUNTEER, Vacancy::ROLE_STUDENT => $vacancy->role_type,
            default => throw new RuntimeException('Unknown vacancy role type.'),
        };
    }

    private function resolveMemberForCandidate(
        Candidate $candidate,
        Vacancy $vacancy,
    ): User {
        if ($candidate->user_id !== null) {
            $linked = User::query()->find($candidate->user_id);
            if ($linked instanceof User) {
                return $linked;
            }
        }

        $email = strtolower($candidate->email);
        $existing = User::query()->where('email', $email)->first();
        if ($existing instanceof User) {
            if ($candidate->user_id !== $existing->id) {
                $candidate->forceFill(['user_id' => $existing->id])->save();
            }

            return $existing;
        }

        $accountRole = $this->accountRoleForVacancy($vacancy);

        $member = User::query()->create([
            'name' => $candidate->name,
            'email' => $email,
            'password' => Hash::make(Str::password(32)),
            'is_active' => true,
        ]);
        $member->syncRoles([$accountRole->value]);

        $candidate->forceFill(['user_id' => $member->id])->save();

        return $member;
    }

    private function accountRoleForVacancy(Vacancy $vacancy): RoleName
    {
        return match ($vacancy->role_type) {
            Vacancy::ROLE_STAFF => RoleName::Staff,
            Vacancy::ROLE_VOLUNTEER => RoleName::Volunteer,
            Vacancy::ROLE_STUDENT => RoleName::Student,
            default => throw new RuntimeException('Unknown vacancy role type.'),
        };
    }

    private function latestPublishedAgreementVersion(string $memberType): ?AgreementTemplateVersion
    {
        return AgreementTemplateVersion::query()
            ->whereHas('template', fn ($query) => $query->where('member_type', $memberType))
            ->orderByDesc('published_at')
            ->orderByDesc('version_number')
            ->first();
    }
}
