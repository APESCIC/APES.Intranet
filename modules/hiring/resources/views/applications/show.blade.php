<x-layouts.app :title="$application->candidate->name" :subtitle="$application->vacancy->title">
    <a class="sg-btn sg-btn-secondary sg-btn-sm mb-6 inline-flex" href="{{ route('hiring.vacancies.show', $application->vacancy) }}">Back to vacancy</a>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="sg-card space-y-4 p-6">
            <p class="text-sm"><span class="text-sg-muted">Stage:</span> <strong>{{ $stages[$application->stage] ?? $application->stage }}</strong></p>
            <p class="text-sm"><span class="text-sg-muted">Email:</span> {{ $application->candidate->email }}</p>
            @if ($application->candidate->phone)
                <p class="text-sm"><span class="text-sg-muted">Phone:</span> {{ $application->candidate->phone }}</p>
            @endif

            @if (session('status'))
                <p class="rounded-md border border-green-600/40 bg-green-600/10 px-3 py-2 text-sm text-green-900 dark:text-green-100">{{ session('status') }}</p>
            @endif
            @if (session('info'))
                <p class="rounded-md border border-amber-600/40 bg-amber-600/10 px-3 py-2 text-sm">{{ session('info') }}</p>
            @endif
            @if ($errors->has('accept'))
                <p class="rounded-md border border-red-600/40 bg-red-600/10 px-3 py-2 text-sm text-red-900 dark:text-red-100">{{ $errors->first('accept') }}</p>
            @endif

            @if ($application->stage === \Modules\Hiring\Models\Application::STAGE_OFFER)
                <form method="post" action="{{ route('hiring.applications.accept-offer', $application) }}" class="border-t border-sg-border pt-4">
                    @csrf
                    <button class="sg-btn sg-btn-primary sg-btn-sm" type="submit">Accept offer</button>
                    <p class="mt-2 text-xs text-sg-muted">Creates a local user (no Cloudron account), starts HR onboarding, and sends an agreement when a template is published.</p>
                </form>
            @endif

            <form method="post" action="{{ route('hiring.applications.stage', $application) }}" class="space-y-2 border-t border-sg-border pt-4">
                @csrf
                <h2 class="text-sm font-medium">Move stage</h2>
                <select class="sg-input w-full" name="to_stage" required>
                    @foreach ($stages as $value => $label)
                        <option value="{{ $value }}" @selected($application->stage === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <textarea class="sg-input w-full" name="note" rows="2" placeholder="Optional note">{{ old('note') }}</textarea>
                <button class="sg-btn sg-btn-primary sg-btn-sm" type="submit">Update stage</button>
            </form>

            <form method="post" action="{{ route('hiring.applications.notes', $application) }}" class="space-y-2 border-t border-sg-border pt-4">
                @csrf
                <h2 class="text-sm font-medium">Add note</h2>
                <textarea class="sg-input w-full" name="body" rows="3" required>{{ old('body') }}</textarea>
                <button class="sg-btn sg-btn-secondary sg-btn-sm" type="submit">Save note</button>
            </form>

            <form method="post" action="{{ route('hiring.applications.interviews', $application) }}" class="space-y-2 border-t border-sg-border pt-4">
                @csrf
                <h2 class="text-sm font-medium">Schedule interview</h2>
                <input class="sg-input w-full" type="datetime-local" name="scheduled_at" required>
                <input class="sg-input w-full" type="text" name="location" placeholder="Location" maxlength="255">
                <textarea class="sg-input w-full" name="notes" rows="2" placeholder="Interview notes"></textarea>
                <button class="sg-btn sg-btn-secondary sg-btn-sm" type="submit">Save interview</button>
            </form>
        </section>

        <section class="space-y-4">
            <div class="sg-card p-6">
                <h2 class="mb-3 text-sm font-medium">Stage history</h2>
                <ul class="space-y-2 text-sm">
                    @forelse ($application->stageEvents as $event)
                        <li>
                            <span class="text-sg-muted">{{ $event->created_at->format('j M Y H:i') }}</span>
                            — {{ $stages[$event->from_stage] ?? ($event->from_stage ?: '—') }}
                            → {{ $stages[$event->to_stage] ?? $event->to_stage }}
                            @if ($event->actor)
                                <span class="text-sg-muted">({{ $event->actor->name }})</span>
                            @endif
                            @if ($event->note)
                                <p class="text-sg-muted">{{ $event->note }}</p>
                            @endif
                        </li>
                    @empty
                        <li class="text-sg-muted">No stage changes yet.</li>
                    @endforelse
                </ul>
            </div>

            <div class="sg-card p-6">
                <h2 class="mb-3 text-sm font-medium">Notes</h2>
                <ul class="space-y-3 text-sm">
                    @forelse ($application->notes as $note)
                        <li class="border-b border-sg-border/70 pb-2">
                            <p class="text-sg-muted">{{ $note->created_at->format('j M Y') }} — {{ $note->actor?->name }}</p>
                            <p>{{ $note->body }}</p>
                        </li>
                    @empty
                        <li class="text-sg-muted">No notes yet.</li>
                    @endforelse
                </ul>
            </div>

            <div class="sg-card p-6">
                <h2 class="mb-3 text-sm font-medium">Interviews</h2>
                <ul class="space-y-2 text-sm">
                    @forelse ($application->interviews as $interview)
                        <li>
                            <strong>{{ $interview->scheduled_at->format('j M Y H:i') }}</strong>
                            @if ($interview->location)
                                — {{ $interview->location }}
                            @endif
                        </li>
                    @empty
                        <li class="text-sg-muted">No interviews scheduled.</li>
                    @endforelse
                </ul>
            </div>
        </section>
    </div>
</x-layouts.app>