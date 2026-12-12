<?php

use App\Core\Access\RoleName;
use App\Core\Audit\AuditLog;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Modules\Operations\Mail\OperationsNoticeMail;
use Modules\Rota\Models\RotaWeek;
use Modules\Rota\Services\RotaArchiver;
use Modules\Rota\Support\RotaCalendarContext;
use Tests\Support\Operations;
use Tests\Support\RotaCalendarFixture;

uses(RefreshDatabase::class);

beforeEach(function () {
    Operations::seedRoles();
    Mail::fake();
    $this->site = Operations::site();
});

it('archives a published week and allows a new draft for the same dates', function () {
    $weekStart = CarbonImmutable::parse('2026-11-16');
    $week = Operations::week($this->site, RotaWeek::STATUS_PUBLISHED, $weekStart);
    $member = Operations::member(RoleName::Staff, ['email' => 'keeper@example.test']);
    Operations::shift($week, $member, CarbonImmutable::parse('2026-11-16 09:00:00'));
    $manager = Operations::member(RoleName::Supervisor);

    $this->actingAs($manager)
        ->post(route('rota.weeks.archive', $week), ['confirm' => '1'])
        ->assertRedirect();

    expect($week->fresh()->archived_at)->not->toBeNull()
        ->and(RotaWeek::query()->where('site_id', $this->site->id)->whereDate('week_start', $weekStart)->exists())->toBeFalse();

    $this->actingAs($manager)
        ->post(route('rota.weeks.store'), [
            'site_id' => $this->site->id,
            'week_of' => $weekStart->toDateString(),
        ])
        ->assertRedirect();

    $replacement = RotaWeek::query()->where('site_id', $this->site->id)->whereDate('week_start', $weekStart)->first();
    expect($replacement)->not->toBeNull()
        ->and($replacement->status)->toBe(RotaWeek::STATUS_DRAFT);

    Mail::assertSent(OperationsNoticeMail::class, fn (OperationsNoticeMail $mail) => $mail->hasTo('keeper@example.test'));
    expect(AuditLog::query()->where('event', 'operations.rota_week_archived')->exists())->toBeTrue();
});

it('restores within 14 days and blocks a conflicting new draft', function () {
    $weekStart = CarbonImmutable::parse('2026-11-16');
    $week = Operations::week($this->site, RotaWeek::STATUS_DRAFT, $weekStart);
    Operations::shift($week, null, CarbonImmutable::parse('2026-11-16 09:00:00'));
    $manager = Operations::member(RoleName::Supervisor);
    app(RotaArchiver::class)->archiveWeek($week, $manager);

    $this->actingAs($manager)
        ->post(route('rota.weeks.restore', $week->id), ['confirm' => '1'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(RotaWeek::withArchived()->find($week->id)?->archived_at)->toBeNull();

    app(RotaArchiver::class)->archiveWeek($week->fresh(), $manager);

    $this->actingAs($manager)
        ->post(route('rota.weeks.store'), [
            'site_id' => $this->site->id,
            'week_of' => $weekStart->toDateString(),
        ])
        ->assertRedirect();

    $this->actingAs($manager)
        ->post(route('rota.weeks.restore', $week->id), ['confirm' => '1'])
        ->assertSessionHasErrors('archive');
});

it('refuses restore after 14 days', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-01 12:00:00'));
    $weekStart = CarbonImmutable::parse('2026-11-16');
    $week = Operations::week($this->site, RotaWeek::STATUS_DRAFT, $weekStart);
    $manager = Operations::member(RoleName::Supervisor);

    $week->forceFill([
        'status' => RotaWeek::STATUS_ARCHIVED,
        'status_before_archive' => RotaWeek::STATUS_DRAFT,
        'archived_at' => now()->subDays(15),
        'archived_by' => $manager->id,
    ])->save();

    $this->actingAs($manager)
        ->post(route('rota.weeks.restore', $week->id), ['confirm' => '1'])
        ->assertSessionHasErrors('archive');
});

it('refuses whole-site archive for a supervisor without manage all', function () {
    $fixture = RotaCalendarFixture::organisation();
    Operations::week($fixture['site'], RotaWeek::STATUS_DRAFT, $fixture['weekStart']->addWeeks(2));

    $this->actingAs($fixture['supervisor'])
        ->post(route('rota.weeks.archive-site'), [
            'site_id' => $fixture['site']->id,
            'confirm' => '1',
        ])
        ->assertForbidden();
});

it('archives one week or a contiguous range from month view', function () {
    $fixture = RotaCalendarFixture::organisation();

    $this->actingAs($fixture['supervisor'])
        ->get(route('rota.calendar', [
            'site' => $fixture['site']->id,
            'view' => RotaCalendarContext::VIEW_MONTH,
            'date' => $fixture['weekStart']->toDateString(),
        ]))
        ->assertOk()
        ->assertSee('data-rota-month-archive', false)
        ->assertSee('Archive this week', false);

    $w2 = Operations::week($fixture['site'], RotaWeek::STATUS_DRAFT, $fixture['weekStart']->addWeek());

    $this->actingAs($fixture['supervisor'])
        ->post(route('rota.weeks.archive', $fixture['week']), ['confirm' => '1'])
        ->assertRedirect();

    expect($fixture['week']->fresh()->archived_at)->not->toBeNull()
        ->and($w2->fresh()->archived_at)->toBeNull();

    $w3 = Operations::week($fixture['site'], RotaWeek::STATUS_DRAFT, $fixture['weekStart']->addWeeks(2));
    $w4 = Operations::week($fixture['site'], RotaWeek::STATUS_DRAFT, $fixture['weekStart']->addWeeks(3));

    $this->actingAs($fixture['supervisor'])
        ->post(route('rota.weeks.archive-range'), [
            'site_id' => $fixture['site']->id,
            'from_week' => $w2->week_start->toDateString(),
            'to_week' => $w4->week_start->toDateString(),
            'confirm' => '1',
        ])
        ->assertRedirect();

    expect($w2->fresh()->archived_at)->not->toBeNull()
        ->and($w3->fresh()->archived_at)->not->toBeNull()
        ->and($w4->fresh()->archived_at)->not->toBeNull();
});

it('sends email when a published week is archived and restored', function () {
    $weekStart = CarbonImmutable::parse('2026-11-16');
    $week = Operations::week($this->site, RotaWeek::STATUS_PUBLISHED, $weekStart);
    $member = Operations::member(RoleName::Staff, ['email' => 'keeper@example.test']);
    Operations::shift($week, $member, CarbonImmutable::parse('2026-11-16 09:00:00'));
    $manager = Operations::member(RoleName::Management);

    app(RotaArchiver::class)->archiveWeek($week, $manager);
    Mail::assertSent(OperationsNoticeMail::class, fn (OperationsNoticeMail $mail) => $mail->hasTo('keeper@example.test') && str_contains($mail->subjectLine, 'withdrawn'));

    Mail::fake();

    $this->actingAs($manager)
        ->post(route('rota.weeks.restore', $week->id), ['confirm' => '1'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    Mail::assertSent(OperationsNoticeMail::class, fn (OperationsNoticeMail $mail) => $mail->hasTo('keeper@example.test') && str_contains($mail->subjectLine, 'restored'));
    expect(AuditLog::query()->where('event', 'operations.rota_week_restored')->exists())->toBeTrue();
});

it('shows a keyboard-usable archive confirmation with a clearly named action', function () {
    $week = Operations::week($this->site, RotaWeek::STATUS_DRAFT, CarbonImmutable::parse('2026-11-16'));
    Operations::shift($week, null, CarbonImmutable::parse('2026-11-16 09:00:00'));
    $manager = Operations::member(RoleName::Supervisor);

    $this->actingAs($manager)
        ->get(route('rota.weeks.show', $week))
        ->assertOk()
        ->assertSee('data-rota-archive-dialog', false)
        ->assertSee('Archive this week', false)
        ->assertSee('data-rota-archive-summary', false);
});
