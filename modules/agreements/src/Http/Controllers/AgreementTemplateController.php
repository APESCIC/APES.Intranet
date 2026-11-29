<?php

namespace Modules\Agreements\Http\Controllers;

use App\Core\Access\AccessMatrix;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Agreements\Models\AgreementTemplate;
use Modules\Agreements\Services\AgreementTemplatePublisher;

final class AgreementTemplateController
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->can(AccessMatrix::LEGAL_ACCESS), 403);

        $templates = AgreementTemplate::query()
            ->with('latestVersion')
            ->orderBy('member_type')
            ->get();

        return view('agreements::templates.index', [
            'templates' => $templates,
        ]);
    }

    public function show(Request $request, AgreementTemplate $template): View
    {
        abort_unless($request->user()?->can(AccessMatrix::LEGAL_ACCESS), 403);

        $versions = $template->versions()->with('createdBy')->get();

        return view('agreements::templates.show', [
            'template' => $template,
            'versions' => $versions,
        ]);
    }

    public function create(Request $request, AgreementTemplate $template): View
    {
        abort_unless($request->user()?->can(AccessMatrix::LEGAL_ACCESS), 403);

        $latest = $template->latestVersion;

        return view('agreements::templates.create-version', [
            'template' => $template,
            'latest' => $latest,
        ]);
    }

    public function store(
        Request $request,
        AgreementTemplate $template,
        AgreementTemplatePublisher $publisher,
    ): RedirectResponse {
        abort_unless($request->user()?->can(AccessMatrix::LEGAL_ACCESS), 403);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:200000'],
            'change_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $publisher->publishVersion(
            $template,
            $request->user(),
            $validated['body'],
            $validated['change_note'] ?? null,
        );

        return redirect()
            ->route('agreements.templates.show', $template)
            ->with('status', 'A new template version is live. Already signed agreements stay on their old version.');
    }
}
