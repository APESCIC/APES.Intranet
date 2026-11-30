<?php

use App\Core\Access\RoleName;
use App\Models\User;
use Database\Seeders\CommunicationsPermissionsSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\Communications\Services\NewsroomFeed;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->seed(CommunicationsPermissionsSeeder::class);
    config(['communications.newsroom_feed_url' => 'https://newsroom.example.test/rss']);
});

it('returns feed items when the Newsroom responds', function () {
    Http::fake([
        'newsroom.example.test/*' => Http::response(<<<'XML'
<?xml version="1.0"?><rss version="2.0"><channel>
<item><title>Demo story</title><link>https://newsroom.example.test/demo</link></item>
</channel></rss>
XML, 200, ['Content-Type' => 'application/rss+xml']),
    ]);

    $items = app(NewsroomFeed::class)->items();
    expect($items)->not->toBeEmpty()
        ->and($items[0]['title'])->toBe('Demo story')
        ->and($items[0]['url'])->toContain('newsroom.example.test');
});

it('keeps the updates page up when the feed fails', function () {
    Http::fake(['newsroom.example.test/*' => Http::response('nope', 500)]);

    $user = User::factory()->create()->assignRole(RoleName::Staff->value);
    $this->actingAs($user)->withSession(['intranet.auth_time' => now()->getTimestamp()])
        ->get(route('communications.updates.index'))
        ->assertOk();

    expect(app(NewsroomFeed::class)->items())->toBe([]);
});
