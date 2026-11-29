<?php

namespace Modules\Agreements\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Modules\Agreements\Models\Agreement;

final class SignedAgreementPdf
{
    public function render(Agreement $agreement): string
    {
        $agreement->loadMissing(['user', 'templateVersion']);

        $version = $agreement->templateVersion;

        $html = view('agreements::pdf.signed', [
            'agreement' => $agreement,
            'bodyHtml' => $version !== null ? $version->body_html : '',
        ])->render();

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }
}
