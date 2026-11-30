<?php

namespace Modules\Hiring\Services;

use Illuminate\Support\Facades\Http;

class MyApesRecruitmentClient
{
    /**
     * @return list<array<string, mixed>>
     */
    public function fetchApplications(): array
    {
        $token = (string) config('hiring.myapes_token');

        if ($token === '') {
            return $this->fixtureRows();
        }

        $baseUrl = rtrim((string) config('hiring.myapes_base_url'), '/');
        if ($baseUrl === '') {
            return [];
        }

        $response = Http::withToken($token)
            ->acceptJson()
            ->get($baseUrl.'/applications');

        if (! $response->successful()) {
            return [];
        }

        $payload = $response->json();
        if (! is_array($payload)) {
            return [];
        }

        $rows = $payload['data'] ?? $payload;
        if (! is_array($rows)) {
            return [];
        }

        return array_values(array_filter($rows, fn ($row) => is_array($row)));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fixtureRows(): array
    {
        $path = dirname(__DIR__, 2).'/resources/fixtures/myapes-applications.json';
        if (! is_readable($path)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        if (! is_array($decoded)) {
            return [];
        }

        return array_values(array_filter($decoded, fn ($row) => is_array($row)));
    }
}
