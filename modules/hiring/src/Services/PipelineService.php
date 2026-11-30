<?php

namespace Modules\Hiring\Services;

use App\Models\User;
use Modules\Hiring\Models\Application;
use Modules\Hiring\Models\ApplicationStageEvent;

class PipelineService
{
    public function moveStage(Application $application, string $toStage, User $actor, ?string $note = null): Application
    {
        $fromStage = $application->stage;

        ApplicationStageEvent::query()->create([
            'application_id' => $application->id,
            'from_stage' => $fromStage,
            'to_stage' => $toStage,
            'note' => $note,
            'actor_id' => $actor->id,
        ]);

        $application->update(['stage' => $toStage]);

        return $application->fresh();
    }
}
