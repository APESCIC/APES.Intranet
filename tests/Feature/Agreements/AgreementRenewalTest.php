<?php

use App\Core\Access\RoleName;
use App\Core\Notifications\Notifications\IntranetAlert;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Modules\Agreements\Models\Agreement;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('sends a 30-day renewal reminder to the member, HR and legal', function () {
    Notification::fake();

    $member = User::factory()->create()->syncRoles([RoleName::Staff->value]);
    $hr = User::factory()->create()->syncRoles([RoleName::Staff->value, RoleName::Hr->value]);
    $legal = User::factory()->create()->syncRoles([RoleName::Staff->value, RoleName::Legal->value]);

    $agreement = Agreement::query()->create([
        'user_id' => $member->id,
        'type' => 'staff',
        'status' => Agreement::STATUS_SIGNED,
        'title' => 'Staff agreement',
        'ends_on' => now()->addDays(30)->toDateString(),
        'signed_at' => now()->subYear(),
    ]);

    $this->artisan('agreements:remind-expiry', ['--days' => 30])
        ->assertSuccessful();

    expect($agreement->fresh()->expiry_reminded_at)->not->toBeNull();

    Notification::assertSentTo($member, IntranetAlert::class);
    Notification::assertSentTo($hr, IntranetAlert::class);
    Notification::assertSentTo($legal, IntranetAlert::class);

    $this->artisan('agreements:remind-expiry', ['--days' => 30])->assertSuccessful();
    Notification::assertSentToTimes($member, IntranetAlert::class, 1);
});

it('marks past-due agreements as expired and flags them on the register', function () {
    $member = User::factory()->create(['name' => 'Expired Member']);
    Agreement::query()->create([
        'user_id' => $member->id,
        'type' => 'staff',
        'status' => Agreement::STATUS_SIGNED,
        'title' => 'Past staff agreement',
        'ends_on' => now()->subDay()->toDateString(),
        'signed_at' => now()->subYear(),
    ]);

    $this->artisan('agreements:remind-expiry')->assertSuccessful();

    expect(Agreement::query()->first()?->status)->toBe(Agreement::STATUS_EXPIRED);

    $viewer = User::factory()->create()->syncRoles([RoleName::Staff->value, RoleName::Legal->value]);
    $this->actingAs($viewer)->withSession(['intranet.auth_time' => now()->getTimestamp()]);

    $this->get(route('agreements.register.index'))
        ->assertOk()
        ->assertSee('Expired Member')
        ->assertSee('Expired')
        ->assertSee('data-expired="1"', false);
});
