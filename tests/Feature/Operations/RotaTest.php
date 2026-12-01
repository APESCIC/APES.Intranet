<?php

use App\Core\Access\RoleName;
use App\Core\Audit\AuditLog;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Modules\Hr\Models\LeaveRequest;
use Modules\Operations\Mail\OperationsNoticeMail;
use Modules\Operations\Models\Availability;
use Modules\Operations\Models\RotaWeek;
use Modules\Operations\Models\Shift;
use Modules\Operations\Models\ShiftTemplate;
use Modules\Operations\Services\ClashDetector;
use Tests\Support\Operations;

uses(RefreshDatabase::class);

beforeEach(function () {
    Operations::seedRoles();
    $this->site = Operations::site();
});

it('lets management create a week from the site templates', function () {
    $management = Operations::member(RoleName::Management, ['team' => 'Office']);
    $this->actingAs($management)->post(route('operations.rota.templates.store'), [
        'site_id' => $this->site->id,
        'name' => 'Morning feed',
        'role' => 'Animal care',
        'weekdays' => [1, 3, 5],
        'starts_at' => '08:00',
        'ends_at' => '12:00',
    ])->assertRedirect();
    ShiftTemplate::query()->create(['site_id' => $this->site->id, 'name' => 'Night check', 'role' => 'Night care', 'weekday' => 7, 'starts_at' => '22:00', 'ends_at' => '02:00', 'active' => true]);

    $this->actingAs($management)->post(route('operations.rota.weeks.store'), [
        'site_id' => $this->site->id,
        'week_of' => '2026-11-18',
    ])->assertRedirect();

    $week = RotaWeek::query()->firstOrFail();
    $shifts = $week->shifts()->get();

    expect($week->week_start->toDateString())->toBe('2026-11-16')
        ->and($week->status)->toBe(RotaWeek::STATUS_DRAFT)
        ->and($shifts)->toHaveCount(4)
        ->and($shifts->first()->starts_at->toDateTimeString())->toBe('2026-11-16 08:00:00')
        ->and($shifts->last()->ends_at->toDateTimeString())->toBe('2026-11-23 02:00:00')
        ->and($shifts->every(fn (Shift $s) => $s->isOpen()))->toBeTrue()
        ->and(AuditLog::query()->where('event', 'operations.rota_created')->exists())->toBeTrue();

    $this->actingAs($management)->post(route('operations.rota.weeks.store'), [
        'site_id' => $this->site->id,
        'week_of' => '2026-11-20',
    ])->assertSessionHasErrors('week_of');
});

it('shows members only their own published shifts', function () {
    $member = Operations::member();
    $colleague = Operations::member();
    $published = Operations::week($this->site);
    $draft = Operations::week($this->site, RotaWeek::STATUS_DRAFT, CarbonImmutable::now()->startOfWeek()->addWeek());

    Operations::shift($published, $member, CarbonImmutable::now()->addDay()->setTime(9, 0), role: 'Published feed');
    Operations::shift($draft, $member, CarbonImmutable::now()->addWeek()->setTime(9, 0), role: 'Draft feed');
    Operations::shift($published, $colleague, CarbonImmutable::now()->addDay()->setTime(13, 0), role: 'Colleague clean');

    $this->actingAs($member)->get(route('operations.rota.index'))
        ->assertOk()
        ->assertSee('Published feed')
        ->assertDontSee('Draft feed')
        ->assertDontSee('Colleague clean');

    $this->actingAs($member)->get(route('operations.rota.weeks.show', $draft))
        ->assertOk()
        ->assertDontSee('Publish and email members', false);
});

it('flags a shift that clashes with unavailability', function () {
    $supervisor = Operations::member(RoleName::Supervisor);
    $member = Operations::member();
    $week = Operations::week($this->site, RotaWeek::STATUS_DRAFT);
    $start = CarbonImmutable::now()->startOfWeek()->addDays(2)->setTime(9, 0);
    $shift = Operations::shift($week, null, $start);
    Availability::query()->create(['user_id' => $member->id, 'starts_at' => $start->addHours(2), 'ends_at' => $start->addHours(4), 'note' => 'College']);

    $this->actingAs($supervisor)->patch(route('operations.rota.shifts.update', $shift), ['user_id' => $member->id])
        ->assertSessionHas('status', fn (string $status) => str_contains($status, 'clash'));

    expect(app(ClashDetector::class)->forShift($shift->refresh()))->toHaveCount(1);

    $this->actingAs($supervisor)->get(route('operations.rota.weeks.show', $week))
        ->assertOk()
        ->assertSee('data-clash-count="1"', false)
        ->assertSee('College');
});

it('flags a member booked on two overlapping shifts', function () {
    $member = Operations::member();
    $week = Operations::week($this->site, RotaWeek::STATUS_DRAFT);
    $start = CarbonImmutable::now()->startOfWeek()->addDay()->setTime(9, 0);
    $first = Operations::shift($week, $member, $start);
    Operations::shift($week, $member, $start->addHours(4));
    $later = Operations::shift($week, $member, $start->addHours(13), 2);

    expect(app(ClashDetector::class)->forShift($first))->toHaveCount(1)
        ->and(app(ClashDetector::class)->forShift($later))->toBe([]);
});

it('keeps a supervisor to the rotas of their own team', function () {
    $other = Operations::site('Office', 'Front desk');
    $supervisor = Operations::member(RoleName::Supervisor);
    $ownWeek = Operations::week($this->site, RotaWeek::STATUS_DRAFT);
    $otherWeek = Operations::week($other, RotaWeek::STATUS_DRAFT);

    $this->actingAs($supervisor)->get(route('operations.rota.weeks.show', $ownWeek))->assertOk();
    $this->actingAs($supervisor)->get(route('operations.rota.weeks.show', $otherWeek))->assertForbidden();
    $this->actingAs(Operations::member())->post(route('operations.rota.weeks.store'), ['site_id' => $this->site->id, 'week_of' => now()->toDateString()])->assertForbidden();
});

it('publishes a week and emails each member with shifts', function () {
    Mail::fake();
    $supervisor = Operations::member(RoleName::Supervisor);
    $member = Operations::member(attributes: ['email' => 'keeper@example.test']);
    $week = Operations::week($this->site, RotaWeek::STATUS_DRAFT);
    Operations::shift($week, $member, CarbonImmutable::now()->startOfWeek()->addDay()->setTime(9, 0));
    Operations::shift($week, null, CarbonImmutable::now()->startOfWeek()->addDays(2)->setTime(9, 0));

    $this->actingAs($supervisor)->post(route('operations.rota.weeks.publish', $week))->assertRedirect();

    expect($week->refresh()->isPublished())->toBeTrue()
        ->and(AuditLog::query()->where('event', 'operations.rota_published')->value('context'))->toMatchArray(['shifts' => 2, 'open_shifts' => 1]);
    Mail::assertSent(OperationsNoticeMail::class, 1);
    Mail::assertSent(OperationsNoticeMail::class, fn (OperationsNoticeMail $mail) => $mail->hasTo('keeper@example.test'));
});

it('shows the next published shift on the dashboard', function () {
    $member = Operations::member();
    Operations::shift(Operations::week($this->site), $member, CarbonImmutable::now()->addHours(3), role: 'Snake feed');

    $this->actingAs($member)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Your next shift')
        ->assertSee('Snake feed');
});

it('lets members record and remove their own unavailability', function () {
    $member = Operations::member();
    $this->actingAs($member)->post(route('operations.rota.availability.store'), [
        'starts_at' => now()->addDay()->format('Y-m-d\TH:i'),
        'ends_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
        'note' => 'Holiday',
    ])->assertRedirect();

    $period = Availability::query()->firstOrFail();
    $this->actingAs(Operations::member())->delete(route('operations.rota.availability.destroy', $period))->assertForbidden();
    $this->actingAs($member)->delete(route('operations.rota.availability.destroy', $period))->assertRedirect();

    expect(Availability::query()->count())->toBe(0);
});

it('shows the week as a person-by-day grid with open shifts and team volunteers', function () {
    $supervisor = Operations::member(RoleName::Supervisor);
    $staff = Operations::member(RoleName::Staff, ['name' => 'Alex Keeper']);
    $volunteer = Operations::member(RoleName::Volunteer, ['name' => 'Vic Volunteer']);
    $student = Operations::member(RoleName::Student, ['name' => 'Sam Student']);
    $outsider = Operations::member(RoleName::Staff, ['name' => 'Other Team', 'team' => 'Office']);

    $weekStart = CarbonImmutable::parse('2026-11-16');
    $week = Operations::week($this->site, RotaWeek::STATUS_DRAFT, $weekStart);
    $monday = $weekStart->setTime(9, 0);
    $tuesday = $weekStart->addDay()->setTime(9, 0);
    $overnight = Operations::shift($week, $staff, $weekStart->addDays(2)->setTime(22, 0), 6, 'Night check');
    Operations::shift($week, $volunteer, $monday, role: 'Morning feed');
    Operations::shift($week, null, $tuesday, role: 'Open clean');

    $this->actingAs($supervisor)->get(route('operations.rota.weeks.show', $week))
        ->assertOk()
        ->assertSee('data-rota-grid', false)
        ->assertSee('data-rota-row="user:'.$staff->id.'"', false)
        ->assertSee('data-rota-row="user:'.$volunteer->id.'"', false)
        ->assertSee('data-rota-row="user:'.$student->id.'"', false)
        ->assertSee('data-rota-row="open"', false)
        ->assertSee('Vic Volunteer')
        ->assertSee('Sam Student')
        ->assertSee('Open shifts')
        ->assertSee('Open clean')
        ->assertSee('Overnight')
        ->assertDontSee('data-rota-row="user:'.$outsider->id.'"', false)
        ->assertSee('data-shift="'.$overnight->id.'"', false);

    $this->actingAs(Operations::member())->get(route('operations.rota.weeks.show', $week))
        ->assertOk()
        ->assertSee('data-rota-grid', false)
        ->assertSee('Download CSV', false)
        ->assertDontSee('Publish and email members', false);
});

it('exposes keyboard-reachable cell controls and dialogs on the week page', function () {
    $supervisor = Operations::member(RoleName::Supervisor);
    $week = Operations::week($this->site, RotaWeek::STATUS_DRAFT, CarbonImmutable::parse('2026-11-16'));

    $html = $this->actingAs($supervisor)->get(route('operations.rota.weeks.show', $week))
        ->assertOk()
        ->assertSee('data-rota-add-cell', false)
        ->assertSee('data-rota-add-dialog', false)
        ->assertSee('data-rota-edit-dialog', false)
        ->assertSee('data-rota-copy-day', false)
        ->assertSee('Person by day rota for this week')
        ->assertSee('focus-visible', false)
        ->getContent();

    expect($html)->toContain('lastTrigger');
});

it('shows hours totals per person and day matching the shifts on the week', function () {
    $supervisor = Operations::member(RoleName::Supervisor);
    $staff = Operations::member(RoleName::Staff, ['name' => 'Totals Keeper']);
    $weekStart = CarbonImmutable::parse('2026-11-16');
    $week = Operations::week($this->site, RotaWeek::STATUS_DRAFT, $weekStart);

    Operations::shift($week, $staff, $weekStart->setTime(9, 0), 8, 'Day care');
    Operations::shift($week, $staff, $weekStart->addDay()->setTime(9, 0), 4, 'Short shift');
    Operations::shift($week, null, $weekStart->setTime(14, 0), 3, 'Open cover');
    Operations::shift($week, $staff, $weekStart->addDays(2)->setTime(22, 0), 6, 'Night check');

    $response = $this->actingAs($supervisor)->get(route('operations.rota.weeks.show', $week));

    $response->assertOk()
        ->assertSee('data-rota-row-total="user:'.$staff->id.'"', false)
        ->assertSee('>18h<', false)
        ->assertSee('data-rota-day-total="2026-11-16"', false)
        ->assertSee('data-rota-day-total="2026-11-17"', false)
        ->assertSee('data-rota-overnight-note', false)
        ->assertSee('Overnight shifts stay on the day they start');

    $html = $response->getContent();
    expect($html)
        ->toContain('data-rota-day-total="2026-11-16" data-rota-day-col="2026-11-16">11h')
        ->toContain('data-rota-day-total="2026-11-17" data-rota-day-col="2026-11-17">4h')
        ->toContain('data-rota-day-total="2026-11-18" data-rota-day-col="2026-11-18">6h')
        ->toContain('data-rota-row-total="user:'.$staff->id.'">18h')
        ->toContain('data-rota-row-total="open">3h');
});

it('shows template colour on the grid, copies a day, and subtracts unpaid breaks from totals', function () {
    $supervisor = Operations::member(RoleName::Supervisor);
    $staff = Operations::member(RoleName::Staff, ['name' => 'Colour Keeper']);
    $weekStart = CarbonImmutable::parse('2026-11-16');
    $week = Operations::week($this->site, RotaWeek::STATUS_DRAFT, $weekStart);
    $template = ShiftTemplate::query()->create([
        'site_id' => $this->site->id,
        'name' => 'Coloured feed',
        'role' => 'Animal care',
        'weekday' => 1,
        'starts_at' => '09:00',
        'ends_at' => '17:00',
        'colour' => '#112233',
        'break_minutes' => 30,
        'active' => true,
    ]);

    $this->actingAs($supervisor)->post(route('operations.rota.weeks.shifts.store', $week), [
        'shift_template_id' => $template->id,
        'day' => '2026-11-16',
        'user_id' => $staff->id,
    ])->assertRedirect();

    $shift = $week->shifts()->where('shift_template_id', $template->id)->firstOrFail();

    $this->actingAs($supervisor)->get(route('operations.rota.weeks.show', $week))
        ->assertOk()
        ->assertSee('data-template-colour="#112233"', false)
        ->assertSee('data-rota-row-total="user:'.$staff->id.'">7.5h', false)
        ->assertSee('data-rota-day-total="2026-11-16" data-rota-day-col="2026-11-16">7.5h', false);

    $this->actingAs($supervisor)->post(route('operations.rota.weeks.copy-day', $week), [
        'from_day' => '2026-11-16',
        'to_day' => '2026-11-17',
    ])->assertRedirect()->assertSessionHas('status');

    expect($week->shifts()->whereDate('starts_at', '2026-11-17')->count())->toBe(1)
        ->and($week->shifts()->whereDate('starts_at', '2026-11-17')->first()->role)->toBe('Animal care')
        ->and($week->shifts()->whereDate('starts_at', '2026-11-17')->first()->user_id)->toBe($staff->id)
        ->and($shift->fresh()->exists)->toBeTrue();

    $this->actingAs($supervisor)->get(route('operations.rota.weeks.show', $week))
        ->assertOk()
        ->assertDontSee('No 20-minute break planned for a shift longer than 6 hours');
});

it('warns on UK Working Time rest risks without blocking assignment', function () {
    $supervisor = Operations::member(RoleName::Supervisor);
    $staff = Operations::member(RoleName::Staff, ['name' => 'Wtr Keeper']);
    $weekStart = CarbonImmutable::parse('2026-11-16');
    $week = Operations::week($this->site, RotaWeek::STATUS_DRAFT, $weekStart);

    $long = Operations::shift($week, $staff, $weekStart->setTime(8, 0), 7, 'Long day');
    $late = Operations::shift($week, $staff, $weekStart->setTime(20, 0), 4, 'Evening');
    Operations::shift($week, $staff, $weekStart->addDays(1)->setTime(8, 0), 10, 'Day two');
    Operations::shift($week, $staff, $weekStart->addDays(2)->setTime(8, 0), 10, 'Day three');
    Operations::shift($week, $staff, $weekStart->addDays(3)->setTime(8, 0), 10, 'Day four');
    Operations::shift($week, $staff, $weekStart->addDays(4)->setTime(8, 0), 10, 'Day five');

    $response = $this->actingAs($supervisor)->get(route('operations.rota.weeks.show', $week));
    $response->assertOk()
        ->assertSee('data-working-time-warnings', false)
        ->assertSee('No 20-minute break planned for a shift longer than 6 hours')
        ->assertSee('Fewer than 11 hours rest after the previous shift')
        ->assertSee('More than 48 hours planned in this week')
        ->assertSee('not legal advice');

    $this->actingAs($supervisor)->patch(route('operations.rota.shifts.update', $long), [
        'role' => 'Long day kept',
        'starts_at' => '2026-11-16T08:00',
        'ends_at' => '2026-11-16T15:00',
        'user_id' => $staff->id,
    ])->assertRedirect()->assertSessionHas('status');

    expect($long->refresh()->role)->toBe('Long day kept')
        ->and($late->user_id)->toBe($staff->id);
});

it('shows no Working Time warnings when the week stays inside the limits', function () {
    $supervisor = Operations::member(RoleName::Supervisor);
    $staff = Operations::member(RoleName::Staff, ['name' => 'Safe Keeper']);
    $weekStart = CarbonImmutable::parse('2026-11-16');
    $week = Operations::week($this->site, RotaWeek::STATUS_DRAFT, $weekStart);
    Operations::shift($week, $staff, $weekStart->setTime(9, 0), 5, 'Morning');
    Operations::shift($week, $staff, $weekStart->addDay()->setTime(9, 0), 5, 'Tuesday');

    $this->actingAs($supervisor)->get(route('operations.rota.weeks.show', $week))
        ->assertOk()
        ->assertDontSee('data-working-time-warnings', false)
        ->assertDontSee('Working Time planning warnings');
});

it('exports every shift on the week as CSV for managers only', function () {
    $supervisor = Operations::member(RoleName::Supervisor);
    $staff = Operations::member(RoleName::Staff, ['name' => 'Csv Keeper']);
    $weekStart = CarbonImmutable::parse('2026-11-16');
    $week = Operations::week($this->site, RotaWeek::STATUS_DRAFT, $weekStart);
    Operations::shift($week, $staff, $weekStart->setTime(9, 0), 8, 'Day care');
    Operations::shift($week, null, $weekStart->addDay()->setTime(10, 0), 4, 'Open clean');

    $csv = $this->actingAs($supervisor)->get(route('operations.rota.weeks.export', $week));
    $csv->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=utf-8');
    $body = $csv->getContent();
    expect($body)
        ->toContain('Person,Role,Day,Start,End,Site')
        ->toContain('"Csv Keeper","Day care","2026-11-16","09:00","17:00","Reptile house"')
        ->toContain('"Open","Open clean","2026-11-17","10:00","14:00","Reptile house"');
    expect(AuditLog::query()->where('event', 'operations.rota_week_exported')->exists())->toBeTrue();

    $this->actingAs(Operations::member(RoleName::Volunteer))->get(route('operations.rota.weeks.export', $week))->assertForbidden();
});

it('lets a manager add and change shifts from a table cell', function () {
    $supervisor = Operations::member(RoleName::Supervisor);
    $member = Operations::member(RoleName::Staff, ['name' => 'Cell Member']);
    $weekStart = CarbonImmutable::parse('2026-11-16');
    $week = Operations::week($this->site, RotaWeek::STATUS_DRAFT, $weekStart);
    $template = ShiftTemplate::query()->create([
        'site_id' => $this->site->id,
        'name' => 'Morning feed',
        'role' => 'Animal care',
        'weekday' => 1,
        'starts_at' => '08:00',
        'ends_at' => '12:00',
        'active' => true,
    ]);

    $this->actingAs($supervisor)->post(route('operations.rota.weeks.shifts.store', $week), [
        'shift_template_id' => $template->id,
        'day' => '2026-11-16',
        'user_id' => $member->id,
    ])->assertRedirect();

    $templated = $week->shifts()->where('shift_template_id', $template->id)->firstOrFail();
    expect($templated->role)->toBe('Animal care')
        ->and($templated->starts_at->toDateTimeString())->toBe('2026-11-16 08:00:00')
        ->and($templated->user_id)->toBe($member->id)
        ->and(AuditLog::query()->where('event', 'operations.shift_added')->exists())->toBeTrue();

    $this->actingAs($supervisor)->post(route('operations.rota.weeks.shifts.store', $week), [
        'role' => 'Night check',
        'starts_at' => '2026-11-17T22:00',
        'ends_at' => '2026-11-18T02:00',
        'user_id' => null,
    ])->assertRedirect();

    $overnight = $week->shifts()->where('role', 'Night check')->firstOrFail();
    expect($overnight->ends_at->toDateTimeString())->toBe('2026-11-18 02:00:00');

    $this->actingAs($supervisor)->patch(route('operations.rota.shifts.update', $overnight), [
        'role' => 'Night care',
        'starts_at' => '2026-11-17T21:00',
        'ends_at' => '2026-11-18T01:00',
        'user_id' => $member->id,
    ])->assertRedirect()->assertSessionHas('status');

    expect($overnight->refresh()->role)->toBe('Night care')
        ->and($overnight->starts_at->format('H:i'))->toBe('21:00')
        ->and($overnight->user_id)->toBe($member->id);

    $this->actingAs(Operations::member())->post(route('operations.rota.weeks.shifts.store', $week), [
        'role' => 'Forbidden',
        'starts_at' => '2026-11-18T09:00',
        'ends_at' => '2026-11-18T17:00',
    ])->assertForbidden();

    $this->actingAs($supervisor)->get(route('operations.rota.weeks.show', $week))
        ->assertOk()
        ->assertSee('data-rota-add-cell', false)
        ->assertSee('data-rota-edit-shift', false)
        ->assertSee('Add a one-off shift');
});

it('lets a manager edit a template and keeps retired shifts on existing weeks', function () {
    $management = Operations::member(RoleName::Management, ['team' => 'Office']);
    $template = ShiftTemplate::query()->create([
        'site_id' => $this->site->id,
        'name' => 'Morning feed',
        'role' => 'Animal care',
        'weekday' => 1,
        'starts_at' => '08:00',
        'ends_at' => '12:00',
        'active' => true,
    ]);
    $existingWeek = Operations::week($this->site, RotaWeek::STATUS_DRAFT, CarbonImmutable::parse('2026-11-09'));
    $kept = Operations::shift($existingWeek, null, CarbonImmutable::parse('2026-11-09 08:00:00'), 4, 'Animal care');
    $kept->update(['shift_template_id' => $template->id]);

    $this->actingAs($management)->patch(route('operations.rota.templates.update', $template), [
        'name' => 'Late morning',
        'role' => 'Senior care',
        'weekday' => 2,
        'starts_at' => '10:00',
        'ends_at' => '14:00',
    ])->assertRedirect();

    expect($template->refresh()->name)->toBe('Late morning')
        ->and($template->role)->toBe('Senior care')
        ->and($template->weekday)->toBe(2)
        ->and(substr((string) $template->starts_at, 0, 5))->toBe('10:00')
        ->and($kept->refresh()->starts_at->format('H:i'))->toBe('08:00');

    $response = $this->actingAs($management)->post(route('operations.rota.weeks.store'), [
        'site_id' => $this->site->id,
        'week_of' => '2026-11-18',
    ]);
    $response->assertSessionHasNoErrors()->assertRedirect();

    $newWeek = RotaWeek::query()
        ->where('site_id', $this->site->id)
        ->whereKeyNot($existingWeek->id)
        ->orderByDesc('id')
        ->firstOrFail();
    $created = $newWeek->shifts()->firstOrFail();
    expect($created->role)->toBe('Senior care')
        ->and($created->starts_at->toDateTimeString())->toBe('2026-11-17 10:00:00');

    $this->actingAs($management)->delete(route('operations.rota.templates.destroy', $template))->assertRedirect();
    expect($template->refresh()->active)->toBeFalse()
        ->and($kept->fresh()->exists)->toBeTrue();

    $cellWeek = Operations::week($this->site, RotaWeek::STATUS_DRAFT, CarbonImmutable::parse('2026-11-23'));
    $active = ShiftTemplate::query()->create([
        'site_id' => $this->site->id,
        'name' => 'Cell template',
        'role' => 'Feed',
        'weekday' => 1,
        'starts_at' => '09:00',
        'ends_at' => '11:00',
        'active' => true,
    ]);

    $this->actingAs($management)->post(route('operations.rota.weeks.shifts.store', $cellWeek), [
        'shift_template_id' => $active->id,
        'day' => '2026-11-23',
    ])->assertRedirect();

    expect($cellWeek->shifts()->where('shift_template_id', $active->id)->exists())->toBeTrue();
});

it('copies a week to the next as a draft, omitting leave and refusing a second copy', function () {
    Mail::fake();
    $supervisor = Operations::member(RoleName::Supervisor);
    $member = Operations::member(RoleName::Staff, ['name' => 'Leave Person']);
    $weekStart = CarbonImmutable::parse('2026-11-16');
    $week = Operations::week($this->site, RotaWeek::STATUS_PUBLISHED, $weekStart);
    Operations::shift($week, $member, $weekStart->setTime(9, 0), role: 'Morning feed');
    Operations::shift($week, null, $weekStart->addDay()->setTime(9, 0), role: 'Open clean');

    LeaveRequest::query()->create([
        'user_id' => $member->id,
        'starts_on' => '2026-11-23',
        'ends_on' => '2026-11-23',
        'days' => 1,
        'status' => LeaveRequest::STATUS_APPROVED,
        'reason' => 'Demo leave',
    ]);

    $this->actingAs($supervisor)->post(route('operations.rota.weeks.copy', $week))
        ->assertRedirect();

    $copied = RotaWeek::query()
        ->where('site_id', $this->site->id)
        ->whereKeyNot($week->id)
        ->orderByDesc('id')
        ->firstOrFail();

    expect($copied->status)->toBe(RotaWeek::STATUS_DRAFT)
        ->and($copied->week_start->toDateString())->toBe('2026-11-23')
        ->and($copied->shifts)->toHaveCount(2);

    $assigned = $copied->shifts()->where('role', 'Morning feed')->firstOrFail();
    expect($assigned->user_id)->toBeNull()
        ->and($assigned->starts_at->toDateString())->toBe('2026-11-23');

    Mail::assertNothingSent();
    expect(AuditLog::query()->where('event', 'operations.rota_copied')->exists())->toBeTrue();

    $this->actingAs($supervisor)->post(route('operations.rota.weeks.copy', $week))
        ->assertSessionHasErrors('copy');
});
