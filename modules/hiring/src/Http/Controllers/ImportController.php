<?php

namespace Modules\Hiring\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;
use Modules\Hiring\Models\Vacancy;
use Modules\Hiring\Services\MyApesRecruitmentClient;
use Modules\Hiring\Services\MyApesRecruitmentImporter;

class ImportController
{
    public function index(): View
    {
        $vacancies = Vacancy::query()
            ->where('status', Vacancy::STATUS_OPEN)
            ->orderBy('title')
            ->get(['id', 'title']);

        return view('hiring::import.index', [
            'vacancies' => $vacancies,
            'usingFixture' => (string) config('hiring.myapes_token') === '',
        ]);
    }

    public function importFromFixture(Request $request, MyApesRecruitmentClient $client, MyApesRecruitmentImporter $importer): RedirectResponse
    {
        $data = $request->validate([
            'vacancy_id' => ['required', 'integer', 'exists:hiring_vacancies,id'],
        ]);

        $result = $importer->importRows(
            $client->fetchApplications(),
            (int) $data['vacancy_id'],
            $request->user(),
        );

        return redirect()
            ->route('hiring.import.index')
            ->with('import_result', $result);
    }

    public function importCsv(Request $request, MyApesRecruitmentImporter $importer): RedirectResponse
    {
        $data = $request->validate([
            'vacancy_id' => ['required', 'integer', 'exists:hiring_vacancies,id'],
            'csv' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        /** @var UploadedFile $file */
        $file = $data['csv'];
        $rows = $this->parseCsv($file->getRealPath());

        $result = $importer->importRows(
            $rows,
            (int) $data['vacancy_id'],
            $request->user(),
        );

        return redirect()
            ->route('hiring.import.index')
            ->with('import_result', $result);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function parseCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            return [];
        }

        $header = fgetcsv($handle);
        if ($header === false) {
            fclose($handle);

            return [];
        }

        $header = array_map(fn ($cell) => strtolower(trim((string) $cell)), $header);
        $rows = [];

        while (($line = fgetcsv($handle)) !== false) {
            if ($line === [null] || $line === false) {
                continue;
            }

            $assoc = [];
            foreach ($header as $index => $key) {
                if ($key === '') {
                    continue;
                }
                $assoc[$key] = $line[$index] ?? null;
            }

            if ($assoc !== []) {
                $rows[] = $assoc;
            }
        }

        fclose($handle);

        return $rows;
    }
}
