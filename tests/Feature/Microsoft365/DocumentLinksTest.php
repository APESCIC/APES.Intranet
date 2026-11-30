<?php

use Database\Seeders\Microsoft365BootstrapSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Microsoft365\Models\MicrosoftLink;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->seed(Microsoft365BootstrapSeeder::class);
});

it('seeds SharePoint document library and OneDrive links with https URLs', function () {
    $docs = MicrosoftLink::query()->where('key', 'sharepoint-docs')->first();
    $onedrive = MicrosoftLink::query()->where('key', 'onedrive')->first();

    expect($docs)->not->toBeNull()
        ->and($docs?->name)->toBe('APES documents')
        ->and($docs?->url)->toStartWith('https://')
        ->and($onedrive)->not->toBeNull()
        ->and($onedrive?->name)->toBe('OneDrive (personal files)')
        ->and($onedrive?->url)->toStartWith('https://');
});
