<?php

namespace Modules\Agreements\Http\Controllers;

use App\Core\Access\AccessMatrix;
use App\Core\Access\SensitiveData;
use App\Core\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Modules\Agreements\Models\OfficialPolicyFile;
use Modules\Agreements\VirusScan\VirusScanner;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class OfficialPolicyFileController
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->can(AccessMatrix::LEGAL_ACCESS), 403);

        $files = OfficialPolicyFile::query()
            ->with('uploadedBy')
            ->whereNull('withdrawn_at')
            ->orderBy('title')
            ->get();

        return view('agreements::policies.index', [
            'files' => $files,
        ]);
    }

    public function store(Request $request, AuditLogger $audit, VirusScanner $scanner): RedirectResponse
    {
        abort_unless($request->user()?->can(AccessMatrix::LEGAL_ACCESS), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'file' => ['required', 'file', 'max:10240', 'mimes:pdf,doc,docx,odt,txt'],
        ]);

        $upload = $data['file'];
        $contents = (string) $upload->get();
        $scan = $scanner->scan($contents, $upload->getClientOriginalName());

        $audit->record('agreements.policy_virus_scan', null, [
            'filename' => $upload->getClientOriginalName(),
            'title' => $data['title'],
            'status' => $scan->status,
            'engine' => $scan->engine,
            'detail' => $scan->detail,
        ]);

        if ($scan->shouldReject((bool) config('agreements.virus_scan_required'))) {
            return redirect()
                ->route('agreements.policies.index')
                ->withErrors(['file' => 'Upload rejected: '.$scan->detail]);
        }

        $disk = (string) config('agreements.uploads.disk');
        $slug = Str::slug($data['title']);
        $baseSlug = $slug !== '' ? $slug : 'policy';
        $slug = $baseSlug;
        $i = 1;
        while (OfficialPolicyFile::query()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$i;
            $i++;
        }

        $path = 'agreements/policies/'.$slug.'-'.Str::random(8).'.'.$upload->getClientOriginalExtension();
        Storage::disk($disk)->put($path, $contents);

        $file = OfficialPolicyFile::query()->create([
            'title' => $data['title'],
            'slug' => $slug,
            'original_name' => $upload->getClientOriginalName(),
            'disk_path' => $path,
            'mime_type' => $upload->getClientMimeType(),
            'size_bytes' => $upload->getSize() ?: 0,
            'checksum_sha256' => hash('sha256', $contents),
            'uploaded_by_id' => $request->user()->id,
        ]);

        $audit->record('agreements.policy_uploaded', $file, [
            'title' => $file->title,
            'disk_path' => $file->disk_path,
            'virus_scan' => $scan->detail,
        ]);

        return redirect()
            ->route('agreements.policies.index')
            ->with('status', 'Uploaded '.$file->title);
    }

    public function download(Request $request, OfficialPolicyFile $officialPolicyFile, SensitiveData $sensitive): StreamedResponse
    {
        abort_unless($request->user()?->can(AccessMatrix::LEGAL_ACCESS), 403);
        abort_if($officialPolicyFile->isWithdrawn(), 404);
        $sensitive->openLegalRecord($officialPolicyFile);

        $disk = (string) config('agreements.uploads.disk');
        abort_unless(Storage::disk($disk)->exists($officialPolicyFile->disk_path), 404);

        return Storage::disk($disk)->response($officialPolicyFile->disk_path, $officialPolicyFile->original_name, [
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'",
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function withdraw(Request $request, OfficialPolicyFile $officialPolicyFile, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()?->can(AccessMatrix::LEGAL_ACCESS), 403);

        $officialPolicyFile->forceFill(['withdrawn_at' => now()])->save();
        $audit->record('agreements.policy_withdrawn', $officialPolicyFile);

        return redirect()
            ->route('agreements.policies.index')
            ->with('status', 'Withdrawn '.$officialPolicyFile->title);
    }
}
