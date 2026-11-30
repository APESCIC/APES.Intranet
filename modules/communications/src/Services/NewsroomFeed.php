<?php

namespace Modules\Communications\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

final class NewsroomFeed
{
    private const CACHE_KEY = 'communications.newsroom_feed';

    private const CACHE_MINUTES = 10;

    /**
     * @return list<array{title: string, url: string, published_at: ?Carbon}>
     */
    public function items(): array
    {
        $url = trim((string) config('communications.newsroom_feed_url'));
        if ($url === '') {
            return [];
        }

        try {
            return Cache::remember(self::CACHE_KEY, now()->addMinutes(self::CACHE_MINUTES), function () use ($url): array {
                return $this->fetch($url);
            });
        } catch (Throwable $exception) {
            Log::warning('Newsroom feed unavailable', [
                'message' => $exception->getMessage(),
            ]);

            return [];
        }
    }

    /**
     * @return list<array{title: string, url: string, published_at: ?Carbon}>
     */
    private function fetch(string $url): array
    {
        $response = Http::timeout(8)->accept('application/rss+xml, application/atom+xml, application/xml, text/xml')->get($url);

        if (! $response->successful()) {
            return [];
        }

        $body = trim($response->body());
        if ($body === '') {
            return [];
        }

        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($body, 'SimpleXMLElement', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if ($xml === false) {
            return [];
        }

        if (isset($xml->channel->item)) {
            return $this->parseRssItems($xml);
        }

        if (isset($xml->entry)) {
            return $this->parseAtomEntries($xml);
        }

        return [];
    }

    /**
     * @return list<array{title: string, url: string, published_at: ?Carbon}>
     */
    private function parseRssItems(\SimpleXMLElement $xml): array
    {
        $items = [];
        foreach ($xml->channel->item as $item) {
            $title = trim((string) ($item->title ?? ''));
            $link = trim((string) ($item->link ?? ''));
            if ($title === '' || $link === '' || ! str_starts_with($link, 'https://')) {
                continue;
            }

            $published = $this->parseDate((string) ($item->pubDate ?? ''));

            $items[] = [
                'title' => $title,
                'url' => $link,
                'published_at' => $published,
            ];
        }

        return array_slice($items, 0, 8);
    }

    /**
     * @return list<array{title: string, url: string, published_at: ?Carbon}>
     */
    private function parseAtomEntries(\SimpleXMLElement $xml): array
    {
        $xml->registerXPathNamespace('atom', 'http://www.w3.org/2005/Atom');

        $items = [];
        foreach ($xml->entry as $entry) {
            $title = trim((string) ($entry->title ?? ''));
            $link = '';
            foreach ($entry->link as $href) {
                $rel = (string) ($href['rel'] ?? 'alternate');
                if ($rel === 'alternate' || $rel === '') {
                    $link = (string) ($href['href'] ?? '');
                    break;
                }
            }

            if ($title === '' || $link === '' || ! str_starts_with($link, 'https://')) {
                continue;
            }

            $published = $this->parseDate((string) ($entry->updated ?? $entry->published ?? ''));

            $items[] = [
                'title' => $title,
                'url' => $link,
                'published_at' => $published,
            ];
        }

        return array_slice($items, 0, 8);
    }

    private function parseDate(string $value): ?Carbon
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
    }
}
