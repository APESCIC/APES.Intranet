<?php

namespace Modules\Agreements\Services;

use App\Core\Audit\AuditLogger;
use App\Core\Notifications\AlertDispatcher;
use App\Core\Notifications\NotificationCategory;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Modules\Agreements\Models\Agreement;
use Modules\Agreements\Models\AgreementTemplateVersion;

final class AgreementSigningService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly SignedAgreementPdf $pdf,
    ) {}

    public function sendForSigning(
        User $actor,
        User $member,
        AgreementTemplateVersion $version,
        ?string $title = null,
        ?string $startsOn = null,
        ?string $endsOn = null,
    ): Agreement {
        $version->loadMissing('template');
        $template = $version->template;
        $defaultTitle = ($template !== null ? $template->title : 'Agreement').' '.$version->version_label;

        $agreement = Agreement::query()->create([
            'user_id' => $member->id,
            'type' => $template !== null ? $template->member_type : 'member',
            'status' => Agreement::STATUS_PENDING,
            'title' => $title !== null && $title !== ''
                ? $title
                : $defaultTitle,
            'template_version_id' => $version->id,
            'version_label' => $version->version_label,
            'starts_on' => $startsOn,
            'ends_on' => $endsOn,
            'content_hash' => hash('sha256', $version->body_html),
        ]);

        AlertDispatcher::send(
            [$member],
            NotificationCategory::AccountSecurity,
            'Please sign your agreement on the APES Intranet.',
            'Open the intranet while signed in to review and sign '.$agreement->title.'.',
            route('agreements.sign.show', $agreement),
        );

        $this->audit->record('agreements.sent_for_signing', $agreement, [
            'member_id' => $member->id,
            'template_version_id' => $version->id,
            'actor_id' => $actor->id,
        ], $actor);

        return $agreement;
    }

    public function sign(
        Agreement $agreement,
        User $member,
        Request $request,
        ?string $signatureDataUrl,
        ?string $typedName,
    ): Agreement {
        if ($agreement->user_id !== $member->id) {
            abort(403);
        }

        if ($agreement->status !== Agreement::STATUS_PENDING) {
            throw ValidationException::withMessages([
                'confirm' => 'This agreement is not waiting for a signature.',
            ]);
        }

        $version = $agreement->templateVersion;
        if ($version === null) {
            throw ValidationException::withMessages([
                'confirm' => 'This agreement has no template version to sign.',
            ]);
        }

        $hasPad = is_string($signatureDataUrl) && str_starts_with($signatureDataUrl, 'data:image/png;base64,');
        $hasTyped = is_string($typedName) && trim($typedName) !== '';

        if (! $hasPad && ! $hasTyped) {
            throw ValidationException::withMessages([
                'signature' => 'Draw a signature or type your full name.',
            ]);
        }

        return DB::transaction(function () use ($agreement, $member, $request, $signatureDataUrl, $typedName, $version, $hasPad): Agreement {
            $disk = (string) config('agreements.uploads.disk');

            if ($hasPad) {
                $path = 'agreements/signatures/'.$agreement->id.'.png';
                $binary = base64_decode(substr((string) $signatureDataUrl, strlen('data:image/png;base64,')), true);
                if ($binary === false || $binary === '') {
                    throw ValidationException::withMessages([
                        'signature' => 'The signature image could not be read.',
                    ]);
                }
                Storage::disk($disk)->put($path, $binary);
            } else {
                $path = 'agreements/signatures/'.$agreement->id.'.typed.txt';
                Storage::disk($disk)->put($path, trim((string) $typedName));
            }

            $agreement->forceFill([
                'status' => Agreement::STATUS_SIGNED,
                'signed_at' => now(),
                'signature_path' => $path,
                'content_hash' => hash('sha256', $version->body_html),
                'version_label' => $version->version_label,
                'signed_ip' => $request->ip(),
                'signed_user_agent' => substr((string) $request->userAgent(), 0, 500),
            ])->save();

            $pdfPath = 'agreements/signed/'.$agreement->id.'.pdf';
            $evidencePath = 'agreements/signed/'.$agreement->id.'.audit.json';
            Storage::disk($disk)->put($pdfPath, $this->pdf->render($agreement->fresh(['user', 'templateVersion'])));
            Storage::disk($disk)->put($evidencePath, json_encode([
                'agreement_id' => $agreement->id,
                'member_id' => $member->id,
                'signed_at' => $agreement->signed_at?->toIso8601String(),
                'content_hash' => $agreement->content_hash,
                'version_label' => $agreement->version_label,
                'template_version_id' => $agreement->template_version_id,
                'signature_path' => $agreement->signature_path,
                'signed_ip' => $agreement->signed_ip,
                'signed_user_agent' => $agreement->signed_user_agent,
                'typed_signature' => ! $hasPad,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            $agreement->forceFill([
                'signed_pdf_path' => $pdfPath,
                'audit_evidence_path' => $evidencePath,
            ])->save();

            $this->audit->record('agreements.signed', $agreement, [
                'member_id' => $member->id,
                'content_hash' => $agreement->content_hash,
                'typed' => ! $hasPad,
                'signed_pdf_path' => $pdfPath,
                'audit_evidence_path' => $evidencePath,
            ], $member);

            return $agreement->refresh();
        });
    }
}
