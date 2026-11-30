<?php

namespace Modules\Hr\Console;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Modules\Hr\Models\TrainingCompletion;
use Modules\Hr\Models\TrainingCourse;
use Modules\Hr\Services\TrainingService;
use RuntimeException;

class SyncLmsCompletions extends Command
{
    protected $signature = 'hr:sync-lms-completions {path? : CSV file path (defaults to storage/app/hr/lms-completions.csv)}';

    protected $description = 'Import LMS training completions from a CSV export';

    public function handle(TrainingService $training): int
    {
        $training->ensureDefaults();

        try {
            $contents = $this->resolveCsvContents();
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $rows = $this->parseCsv($contents);
        if ($rows === []) {
            $this->warn('No rows found in the LMS completion export.');

            return self::SUCCESS;
        }

        $imported = 0;
        $skipped = 0;

        foreach ($rows as $row) {
            $user = User::query()->where('email', $row['email'])->first();
            $course = TrainingCourse::query()->where('code', $row['course_code'])->first();

            if ($user === null || $course === null) {
                $skipped++;

                continue;
            }

            TrainingCompletion::query()->firstOrCreate(
                [
                    'user_id' => $user->id,
                    'course_id' => $course->id,
                    'completed_on' => $row['completed_on']->toDateString(),
                ],
                [
                    'expires_on' => $row['expires_on']?->toDateString(),
                    'notes' => $row['notes'],
                ],
            );

            $imported++;
        }

        $this->info("Imported {$imported} completion(s); skipped {$skipped} row(s) with no matching member or course.");

        return self::SUCCESS;
    }

    private function resolveCsvContents(): string
    {
        $path = $this->argument('path');

        if (is_string($path) && $path !== '') {
            if (! is_file($path)) {
                throw new RuntimeException("CSV not found at {$path}.");
            }

            $contents = file_get_contents($path);
            if ($contents === false || trim($contents) === '') {
                throw new RuntimeException("CSV at {$path} is empty.");
            }

            return $contents;
        }

        $token = (string) config('hr.lms_webservice_token');
        $webserviceUrl = trim((string) config('hr.lms_webservice_url'));

        if ($token !== '' && $webserviceUrl !== '') {
            $response = Http::timeout(30)
                ->withToken($token)
                ->accept('text/csv')
                ->get($webserviceUrl);

            if ($response->successful() && trim($response->body()) !== '') {
                return $response->body();
            }

            $this->warn('LMS webservice export failed or was empty; falling back to the default CSV file.');
        }

        $default = storage_path('app/hr/lms-completions.csv');
        if (! is_file($default)) {
            throw new RuntimeException("Default CSV not found at {$default}. Pass a path or configure the LMS webservice.");
        }

        $contents = file_get_contents($default);
        if ($contents === false || trim($contents) === '') {
            throw new RuntimeException("Default CSV at {$default} is empty.");
        }

        return $contents;
    }

    /**
     * @return list<array{email: string, course_code: string, completed_on: Carbon, expires_on: ?Carbon, notes: ?string}>
     */
    private function parseCsv(string $contents): array
    {
        $stream = fopen('php://memory', 'r+b');
        if ($stream === false) {
            return [];
        }

        fwrite($stream, $contents);
        rewind($stream);

        $header = fgetcsv($stream);
        if ($header === false) {
            fclose($stream);

            return [];
        }

        $header = array_map(fn ($col) => strtolower(trim((string) $col)), $header);
        $rows = [];

        while (($data = fgetcsv($stream)) !== false) {
            if ($data === [null] || $data === []) {
                continue;
            }

            $row = [];
            foreach ($header as $index => $column) {
                $row[$column] = trim((string) ($data[$index] ?? ''));
            }

            $email = $row['email'] ?? '';
            $courseCode = $row['course_code'] ?? '';
            $completed = $row['completed_on'] ?? '';

            if ($email === '' || $courseCode === '' || $completed === '') {
                continue;
            }

            try {
                $completedOn = Carbon::parse($completed)->startOfDay();
                $expiresOn = filled($row['expires_on'] ?? null) ? Carbon::parse($row['expires_on'])->startOfDay() : null;
            } catch (\Throwable) {
                continue;
            }

            $rows[] = [
                'email' => strtolower($email),
                'course_code' => $courseCode,
                'completed_on' => $completedOn,
                'expires_on' => $expiresOn,
                'notes' => filled($row['notes'] ?? null) ? $row['notes'] : 'Imported from LMS CSV',
            ];
        }

        fclose($stream);

        return $rows;
    }
}
