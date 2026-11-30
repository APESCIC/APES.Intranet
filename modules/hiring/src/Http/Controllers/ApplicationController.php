<?php

namespace Modules\Hiring\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Hiring\Models\Application;
use Modules\Hiring\Models\ApplicationNote;
use Modules\Hiring\Models\Candidate;
use Modules\Hiring\Models\Interview;
use Modules\Hiring\Models\Vacancy;
use Modules\Hiring\Services\HiringService;
use Modules\Hiring\Services\PipelineService;
use RuntimeException;

class ApplicationController
{
    public function index(Request $request): View
    {
        $stage = $request->query('stage');

        $applications = Application::query()
            ->with(['vacancy', 'candidate'])
            ->when(is_string($stage) && $stage !== '', fn ($q) => $q->where('stage', $stage))
            ->orderByDesc('updated_at')
            ->paginate(24)
            ->withQueryString();

        return view('hiring::applications.index', [
            'applications' => $applications,
            'stages' => config('hiring.application_stages'),
            'currentStage' => is_string($stage) ? $stage : '',
        ]);
    }

    public function create(Vacancy $vacancy): View
    {
        return view('hiring::applications.create', [
            'vacancy' => $vacancy,
        ]);
    }

    public function store(Request $request, Vacancy $vacancy): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'external_source' => ['nullable', 'string', 'max:100'],
            'external_id' => ['nullable', 'string', 'max:255'],
        ]);

        $candidate = Candidate::query()->firstOrCreate(
            ['email' => strtolower($data['email'])],
            ['name' => $data['name'], 'phone' => $data['phone'] ?? null],
        );

        if ($candidate->name !== $data['name'] || ($data['phone'] ?? null) !== $candidate->phone) {
            $candidate->update([
                'name' => $data['name'],
                'phone' => $data['phone'] ?? null,
            ]);
        }

        $application = Application::query()->firstOrCreate(
            [
                'vacancy_id' => $vacancy->id,
                'candidate_id' => $candidate->id,
            ],
            [
                'stage' => Application::STAGE_APPLIED,
                'external_source' => $data['external_source'] ?? null,
                'external_id' => $data['external_id'] ?? null,
            ],
        );

        return redirect()->route('hiring.applications.show', $application);
    }

    public function show(Application $application): View
    {
        $application->load([
            'vacancy',
            'candidate',
            'stageEvents.actor',
            'notes.actor',
            'interviews.creator',
        ]);

        return view('hiring::applications.show', [
            'application' => $application,
            'stages' => config('hiring.application_stages'),
        ]);
    }

    public function acceptOffer(Request $request, Application $application, HiringService $hiring): RedirectResponse
    {
        try {
            $result = $hiring->acceptOffer($application, $request->user());
        } catch (RuntimeException $exception) {
            return redirect()
                ->route('hiring.applications.show', $application)
                ->withErrors(['accept' => $exception->getMessage()]);
        }

        $message = 'Offer accepted. Onboarding checklist started for '.$result->member->name.'.';
        if ($result->agreement !== null) {
            $message .= ' Agreement sent for signing.';
        }

        $redirect = redirect()
            ->route('hiring.applications.show', $application)
            ->with('status', $message);

        if ($result->agreementSkipReason !== null) {
            $redirect->with('info', $result->agreementSkipReason);
        }

        return $redirect;
    }

    public function moveStage(Request $request, Application $application, PipelineService $pipeline): RedirectResponse
    {
        $stages = array_keys(config('hiring.application_stages'));

        $data = $request->validate([
            'to_stage' => ['required', 'string', 'in:'.implode(',', $stages)],
            'note' => ['nullable', 'string', 'max:5000'],
        ]);

        $pipeline->moveStage($application, $data['to_stage'], $request->user(), $data['note'] ?? null);

        return redirect()->route('hiring.applications.show', $application);
    }

    public function storeNote(Request $request, Application $application): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:10000'],
        ]);

        ApplicationNote::query()->create([
            'application_id' => $application->id,
            'body' => $data['body'],
            'actor_id' => $request->user()->id,
        ]);

        return redirect()->route('hiring.applications.show', $application);
    }

    public function storeInterview(Request $request, Application $application): RedirectResponse
    {
        $data = $request->validate([
            'scheduled_at' => ['required', 'date'],
            'location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        Interview::query()->create([
            'application_id' => $application->id,
            'scheduled_at' => $data['scheduled_at'],
            'location' => $data['location'] ?? null,
            'notes' => $data['notes'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('hiring.applications.show', $application);
    }
}
