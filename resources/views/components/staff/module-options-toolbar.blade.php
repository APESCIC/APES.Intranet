@props(['area'])

@php
    use App\Core\Staff\StaffModuleOptionsCatalog;

    $definition = StaffModuleOptionsCatalog::area($area);
    $user = auth()->user();
@endphp

@if ($definition !== null && $user !== null && $user->can($definition['permission']))
    <p class="mb-4 flex flex-wrap items-center gap-3" data-staff-module-options-toolbar data-staff-module-options-area="{{ $area }}">
        <a
            href="{{ route('staff.module-options.show', $area) }}"
            class="sg-btn sg-btn-secondary sg-btn-sm"
            data-staff-module-options-button
        >
            Options and settings
        </a>
    </p>
@endif