<?php

namespace Modules\Hiring\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Hiring\Models\Vacancy;

class VacancyController
{
    public function index(Request $request): View
    {
        $vacancies = Vacancy::query()
            ->with('creator')
            ->withCount('applications')
            ->orderByDesc('created_at')
            ->paginate(24);

        return view('hiring::vacancies.index', [
            'vacancies' => $vacancies,
            'roleTypes' => config('hiring.role_types'),
            'statuses' => config('hiring.vacancy_statuses'),
        ]);
    }

    public function create(): View
    {
        return view('hiring::vacancies.create', [
            'roleTypes' => config('hiring.role_types'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'role_type' => ['required', 'in:staff,volunteer,student'],
            'description' => ['nullable', 'string', 'max:10000'],
            'closes_on' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        $vacancy = Vacancy::query()->create([
            ...$data,
            'status' => Vacancy::STATUS_OPEN,
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('hiring.vacancies.show', $vacancy);
    }

    public function show(Vacancy $vacancy): View
    {
        $vacancy->load(['creator', 'applications.candidate']);

        return view('hiring::vacancies.show', [
            'vacancy' => $vacancy,
            'roleTypes' => config('hiring.role_types'),
            'statuses' => config('hiring.vacancy_statuses'),
            'stages' => config('hiring.application_stages'),
        ]);
    }

    public function close(Request $request, Vacancy $vacancy): RedirectResponse
    {
        if (! $vacancy->isOpen()) {
            return redirect()->route('hiring.vacancies.show', $vacancy);
        }

        $vacancy->update(['status' => Vacancy::STATUS_CLOSED]);

        return redirect()->route('hiring.vacancies.show', $vacancy);
    }
}
