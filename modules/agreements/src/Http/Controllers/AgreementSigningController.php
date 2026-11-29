<?php

namespace Modules\Agreements\Http\Controllers;

use App\Core\Access\AccessMatrix;
use App\Core\Audit\AuditLogger;
use App\Core\Auth\Exceptions\FreshSignInRequired;
use App\Core\Auth\FreshSignIn;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\Agreements\Models\Agreement;
use Modules\Agreements\Models\AgreementTemplateVersion;
use Modules\Agreements\Services\AgreementSigningService;

final class AgreementSigningController
{
    public function create(Request $request): View
    {
        abort_unless($request->user()?->can(AccessMatrix::LEGAL_ACCESS), 403);

        $versions = AgreementTemplateVersion::query()
            ->with('template')
            ->orderByDesc('published_at')
            ->limit(100)
            ->get();

        $members = User::query()->orderBy('name')->limit(500)->get(['id', 'name', 'email']);

        return view('agreements::signing.send', [
            'versions' => $versions,
            'members' => $members,
        ]);
    }

    public function store(Request $request, AgreementSigningService $signing): RedirectResponse
    {
        abort_unless($request->user()?->can(AccessMatrix::LEGAL_ACCESS), 403);

        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'template_version_id' => ['required', 'integer', Rule::exists('agreement_template_versions', 'id')],
            'title' => ['nullable', 'string', 'max:255'],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
        ]);

        $member = User::query()->findOrFail($data['user_id']);
        $version = AgreementTemplateVersion::query()->findOrFail($data['template_version_id']);

        $agreement = $signing->sendForSigning(
            $request->user(),
            $member,
            $version,
            $data['title'] ?? null,
            $data['starts_on'] ?? null,
            $data['ends_on'] ?? null,
        );

        return redirect()
            ->route('agreements.register.index', ['status' => Agreement::STATUS_PENDING])
            ->with('status', 'Sent for signing: '.$agreement->title);
    }

    public function show(Request $request, Agreement $agreement, AuditLogger $audit): View
    {
        abort_unless($request->user()?->id === $agreement->user_id, 403);
        abort_unless($agreement->status === Agreement::STATUS_PENDING, 404);

        if (! (new FreshSignIn($request->session()))->isFresh()) {
            throw new FreshSignInRequired('A recent Cloudron sign-in is needed to sign this agreement.');
        }

        $audit->record('agreements.sign_page_viewed', $agreement);
        $agreement->loadMissing('templateVersion');

        $version = $agreement->templateVersion;

        return view('agreements::signing.sign', [
            'agreement' => $agreement,
            'bodyHtml' => $version !== null ? $version->body_html : '',
        ]);
    }

    public function storeSignature(Request $request, Agreement $agreement, AgreementSigningService $signing): RedirectResponse
    {
        abort_unless($request->user()?->id === $agreement->user_id, 403);

        $data = $request->validate([
            'signature' => ['nullable', 'string', 'max:500000'],
            'signature_typed' => ['nullable', 'string', 'max:200'],
            'confirm' => ['accepted'],
        ]);

        $signing->sign(
            $agreement,
            $request->user(),
            $request,
            $data['signature'] ?? null,
            $data['signature_typed'] ?? null,
        );

        return redirect()
            ->route('agreements.mine')
            ->with('status', 'You signed '.$agreement->title.'.');
    }
}
