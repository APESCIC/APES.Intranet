<?php

namespace Modules\Agreements\Http\Controllers;

use App\Core\Access\AccessMatrix;
use App\Core\Access\SensitiveData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Modules\Agreements\Models\Agreement;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class AgreementRegisterController
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->can(AccessMatrix::LEGAL_ACCESS), 403);

        $agreements = $this->filteredQuery($request)
            ->with('user')
            ->orderByDesc('updated_at')
            ->paginate(50)
            ->withQueryString();

        return view('agreements::register.index', [
            'agreements' => $agreements,
            'status' => (string) $request->string('status'),
            'q' => (string) $request->string('q'),
            'statuses' => Agreement::STATUSES,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        abort_unless($request->user()?->can(AccessMatrix::LEGAL_ACCESS), 403);

        $rows = $this->filteredQuery($request)
            ->with('user')
            ->orderByDesc('updated_at')
            ->get();

        $filename = 'agreements-register-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fputcsv($out, ['Member', 'Email', 'Type', 'Title', 'Status', 'Version', 'Starts', 'Ends', 'Signed at', 'PDF']);

            foreach ($rows as $agreement) {
                fputcsv($out, [
                    $agreement->user?->name,
                    $agreement->user?->email,
                    $agreement->type,
                    $agreement->title,
                    $agreement->status,
                    $agreement->version_label,
                    $agreement->starts_on?->format('Y-m-d'),
                    $agreement->ends_on?->format('Y-m-d'),
                    $agreement->signed_at?->toIso8601String(),
                    $agreement->hasStoredPdf() ? 'stored' : '',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function pdf(Request $request, Agreement $agreement, SensitiveData $sensitive): StreamedResponse
    {
        abort_unless($request->user()?->can(AccessMatrix::LEGAL_ACCESS), 403);
        $sensitive->openLegalRecord($agreement);
        abort_unless($agreement->hasStoredPdf(), 404);

        return $this->privateFileResponse($agreement->signed_pdf_path, 'application/pdf');
    }

    public function auditEvidence(Request $request, Agreement $agreement, SensitiveData $sensitive): StreamedResponse
    {
        abort_unless($request->user()?->can(AccessMatrix::LEGAL_ACCESS), 403);
        $sensitive->openLegalRecord($agreement);
        abort_unless($agreement->hasAuditEvidence(), 404);

        return $this->privateFileResponse($agreement->audit_evidence_path, 'application/json');
    }

    private function privateFileResponse(?string $path, string $contentType): StreamedResponse
    {
        abort_unless(is_string($path) && $path !== '', 404);

        $disk = (string) config('agreements.uploads.disk');
        abort_unless(Storage::disk($disk)->exists($path), 404);

        return Storage::disk($disk)->response($path, null, [
            'Content-Type' => $contentType,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'",
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * @return Builder<Agreement>
     */
    private function filteredQuery(Request $request): Builder
    {
        $query = Agreement::query();

        $status = (string) $request->string('status');
        if ($status !== '' && in_array($status, Agreement::STATUSES, true)) {
            $query->where('status', $status);
        }

        $q = trim((string) $request->string('q'));
        if ($q !== '') {
            $query->where(function ($inner) use ($q): void {
                $inner->where('title', 'like', '%'.$q.'%')
                    ->orWhere('type', 'like', '%'.$q.'%')
                    ->orWhereHas('user', function ($users) use ($q): void {
                        $users->where('name', 'like', '%'.$q.'%')
                            ->orWhere('email', 'like', '%'.$q.'%');
                    });
            });
        }

        return $query;
    }
}
