<?php

namespace Modules\Agreements\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Agreements\Models\AgreementTemplate;
use Modules\Agreements\Models\AgreementTemplateVersion;

final class AgreementTemplatePublisher
{
    public function publishVersion(
        AgreementTemplate $template,
        User $publisher,
        string $bodyHtml,
        ?string $changeNote = null,
    ): AgreementTemplateVersion {
        return DB::transaction(function () use ($template, $publisher, $bodyHtml, $changeNote): AgreementTemplateVersion {
            $latestNumber = (int) $template->versions()->max('version_number');
            $nextNumber = $latestNumber + 1;

            return AgreementTemplateVersion::query()->create([
                'agreement_template_id' => $template->id,
                'version_number' => $nextNumber,
                'version_label' => 'v'.$nextNumber,
                'body_html' => $bodyHtml,
                'change_note' => $changeNote,
                'created_by_id' => $publisher->id,
                'published_at' => now(),
            ]);
        });
    }

    public function seedIfMissing(AgreementTemplate $template, User $publisher, string $bodyHtml): AgreementTemplateVersion
    {
        $existing = $template->latestVersion;
        if ($existing instanceof AgreementTemplateVersion) {
            return $existing;
        }

        return $this->publishVersion($template, $publisher, $bodyHtml, 'Initial version');
    }
}
