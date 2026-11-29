<?php

namespace Modules\Agreements\Http\Controllers;

use App\Core\Access\AccessMatrix;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\Agreements\Models\LegalOrganisationRecord;

final class LegalRegisterController
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->can(AccessMatrix::LEGAL_ACCESS), 403);

        $records = LegalOrganisationRecord::query()
            ->with('owner')
            ->orderBy('ends_on')
            ->orderBy('title')
            ->paginate(50);

        return view('agreements::legal.index', [
            'records' => $records,
            'kinds' => LegalOrganisationRecord::KINDS,
            'owners' => User::query()->orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can(AccessMatrix::LEGAL_ACCESS), 403);

        $data = $request->validate([
            'kind' => ['required', Rule::in(LegalOrganisationRecord::KINDS)],
            'title' => ['required', 'string', 'max:255'],
            'counterparty' => ['nullable', 'string', 'max:255'],
            'owner_id' => ['required', 'exists:users,id'],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        LegalOrganisationRecord::query()->create($data);

        return redirect()
            ->route('agreements.legal.index')
            ->with('status', 'Legal register entry saved.');
    }
}
