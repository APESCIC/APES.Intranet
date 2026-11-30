<?php

use App\Core\Access\RoleName;
use App\Models\User;
use Database\Seeders\CommunicationsPermissionsSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->seed(CommunicationsPermissionsSeeder::class);
    config(['communications.newsroom_feed_url' => 'https://newsroom.example.test/feed.xml']);
    Cache::forget('communications.newsroom_feed');
});

it('shows newsroom stories on the updates page when the feed succeeds', function () {
    Http::fake([
        'newsroom.example.test/*' => Http::response(<<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>APES Newsroom</title>
    <item>
      <title>Rescue centre opens new unit</title>
      <link>https://newsroom.example.test/stories/new-unit</link>
      <pubDate>Mon, 01 Sep 2025 09:00:00 +0000</pubDate>
    </item>
  </channel>
</rss>
XML, 200, ['Content-Type' => 'application/rss+xml']),
    ]);

    $staff = User::factory()->create()->assignRole(RoleName::Staff->value);

    $this->actingAs($staff)->get(route('communications.updates.index'))
        ->assertOk()
        ->assertSee('Rescue centre opens new unit')
        ->assertSee('https://newsroom.example.test/stories/new-unit', false)
        ->assertSee('APES Engage (Viva Engage)');
});

it('keeps the updates page available when the feed fails', function () {
    Http::fake([
        'newsroom.example.test/*' => Http::response('Unavailable', 503),
    ]);

    $staff = User::factory()->create()->assignRole(RoleName::Staff->value);

    $this->actingAs($staff)->get(route('communications.updates.index'))
        ->assertOk()
        ->assertSee('No updates yet.');
});
