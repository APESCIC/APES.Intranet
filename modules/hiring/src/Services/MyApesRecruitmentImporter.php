<?php

namespace Modules\Hiring\Services;

use App\Models\User;
use Illuminate\Support\Arr;
use Modules\Hiring\Models\Application;
use Modules\Hiring\Models\ApplicationStageEvent;
use Modules\Hiring\Models\Candidate;
use Modules\Hiring\Models\Vacancy;

class MyApesRecruitmentImporter
{
    public const EXTERNAL_SOURCE = 'myapes';

    /**
     * @param  iterable<int, array<string, mixed>>  $rows
     * @return array{imported: int, skipped: int}
     */
    public function importRows(iterable $rows, ?int $vacancyId, User $actor): array
    {
        $imported = 0;
        $skipped = 0;

        foreach ($rows as $row) {
            if (! is_array($row)) {
                $skipped++;

                continue;
            }

            $externalId = $this->stringValue($row, 'external_id');
            $email = strtolower($this->stringValue($row, 'email'));
            $name = $this->stringValue($row, 'name');

            if ($externalId === '' || $email === '' || $name === '') {
                $skipped++;

                continue;
            }

            if (Application::query()
                ->where('external_source', self::EXTERNAL_SOURCE)
                ->where('external_id', $externalId)
                ->exists()) {
                $skipped++;

                continue;
            }

            $resolvedVacancyId = $this->resolveVacancyId($row, $vacancyId);
            if ($resolvedVacancyId === null || ! Vacancy::query()->whereKey($resolvedVacancyId)->exists()) {
                $skipped++;

                continue;
            }

            $candidate = Candidate::query()->firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'phone' => $this->optionalString($row, 'phone'),
                ],
            );

            $phone = $this->optionalString($row, 'phone');
            if ($candidate->name !== $name || $phone !== $candidate->phone) {
                $candidate->update([
                    'name' => $name,
                    'phone' => $phone,
                ]);
            }

            $application = Application::query()->create([
                'vacancy_id' => $resolvedVacancyId,
                'candidate_id' => $candidate->id,
                'stage' => Application::STAGE_APPLIED,
                'external_source' => self::EXTERNAL_SOURCE,
                'external_id' => $externalId,
            ]);

            ApplicationStageEvent::query()->create([
                'application_id' => $application->id,
                'from_stage' => null,
                'to_stage' => Application::STAGE_APPLIED,
                'note' => 'Imported from MyAPES Recruitment.',
                'actor_id' => $actor->id,
            ]);

            $imported++;
        }

        return [
            'imported' => $imported,
            'skipped' => $skipped,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function resolveVacancyId(array $row, ?int $defaultVacancyId): ?int
    {
        $rowVacancy = Arr::get($row, 'vacancy_id');

        if ($rowVacancy !== null && $rowVacancy !== '') {
            return (int) $rowVacancy;
        }

        return $defaultVacancyId;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function stringValue(array $row, string $key): string
    {
        $value = Arr::get($row, $key);

        if (! is_string($value) && ! is_numeric($value)) {
            return '';
        }

        return trim((string) $value);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function optionalString(array $row, string $key): ?string
    {
        $value = $this->stringValue($row, $key);

        return $value === '' ? null : $value;
    }
}
