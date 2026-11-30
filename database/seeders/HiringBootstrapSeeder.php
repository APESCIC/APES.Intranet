<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Hiring\Models\Application;
use Modules\Hiring\Models\Candidate;
use Modules\Hiring\Models\Vacancy;

/**
 * Cloudron deploy after RolesAndPermissionsSeeder (deploy/cloudron/activate-release.sh).
 * Demo data uses fake @example.test addresses only.
 */
class HiringBootstrapSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(HiringPermissionsSeeder::class);

        $creator = User::query()->first();
        if ($creator === null) {
            return;
        }

        $vacancy = Vacancy::query()->firstOrCreate(
            ['title' => 'Demo support worker'],
            [
                'role_type' => Vacancy::ROLE_STAFF,
                'description' => 'Fake demo vacancy for local preview only.',
                'status' => Vacancy::STATUS_OPEN,
                'created_by' => $creator->id,
            ],
        );

        $candidate = Candidate::query()->firstOrCreate(
            ['email' => 'applicant.demo@example.test'],
            [
                'name' => 'Alex Applicant',
                'phone' => '07700 900123',
            ],
        );

        Application::query()->firstOrCreate(
            [
                'vacancy_id' => $vacancy->id,
                'candidate_id' => $candidate->id,
            ],
            [
                'stage' => Application::STAGE_APPLIED,
            ],
        );
    }
}
