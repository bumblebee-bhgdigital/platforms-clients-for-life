{{--
    Detailseite Clients-for-Life-Instanz (nx-Design-System): Eigenschaften + Platzhalter-Bereiche.
    Beziehungsnetz / Touchpoints / Gesundheitscheck / Jahresmeeting folgen in eigenen Boards und docken hier als Bereiche an.
--}}

<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar :title="$client->title" />
    </x-slot>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[
            ['label' => 'Clients for Life', 'href' => route('clients-for-life.dashboard'), 'icon' => 'heart'],
            ['label' => $client->title],
        ]">
            @can('update', $client)
                {{-- ≥2 Aktionen -> ein Dropdown --}}
                <x-nx-dropdown label="Aktionen">
                    <x-nx-dropdown-item wire:click="openEdit">@svg('heroicon-o-pencil-square', 'w-4 h-4') Bearbeiten</x-nx-dropdown-item>
                    @if($client->status !== \Platform\ClientsForLife\Enums\ClientsForLifeStatus::ACTIVE)
                        <x-nx-dropdown-item wire:click="activate">@svg('heroicon-o-check-circle', 'w-4 h-4') Aktivieren</x-nx-dropdown-item>
                    @endif
                    @if($client->status !== \Platform\ClientsForLife\Enums\ClientsForLifeStatus::ARCHIVED)
                        <x-nx-dropdown-item wire:click="archive" wire:confirm="Instanz archivieren?">@svg('heroicon-o-archive-box', 'w-4 h-4') Archivieren</x-nx-dropdown-item>
                    @endif
                    @can('delete', $client)
                        <x-nx-dropdown-divider />
                        <x-nx-dropdown-item variant="danger" wire:click="deleteClient" wire:confirm="Instanz löschen? (Soft-Delete)">@svg('heroicon-o-trash', 'w-4 h-4') Löschen</x-nx-dropdown-item>
                    @endcan
                </x-nx-dropdown>
            @endcan
        </x-ui-page-actionbar>
    </x-slot>

    <x-ui-page-container width="contained" spacing="space-y-6">
        @if(session('error'))
            <x-nx-callout variant="danger" icon="heroicon-o-exclamation-triangle" title="Fehler">{{ session('error') }}</x-nx-callout>
        @endif

        {{-- Kopf --}}
        <div class="flex items-start justify-between gap-4">
            <div class="min-w-0">
                <h1 class="m-0 text-xl font-semibold text-[color:var(--nx-text)] truncate">{{ $client->title }}</h1>
                @if($client->description)
                    <p class="mt-1 mb-0 text-sm text-[color:var(--nx-muted)] whitespace-pre-line">{{ $client->description }}</p>
                @endif
            </div>
            <x-nx-badge :variant="$client->status->badgeVariant()" dot>{{ $client->status->label() }}</x-nx-badge>
        </div>

        {{-- Eigenschaften --}}
        <x-nx-card>
            <x-nx-property-row icon="heroicon-o-building-office" label="Kunden-Knoten">
                <div class="flex flex-wrap items-center gap-2">
                    @forelse($nodes as $node)
                        <a href="{{ route('organization.entities.show', $node) }}" wire:navigate class="inline-flex items-center gap-1 text-sm hover:underline">
                            {{ $node->name }}
                            @if($node->type)<span class="text-xs text-[color:var(--nx-muted)]">({{ $node->type->name }})</span>@endif
                        </a>
                    @empty
                        <span class="text-[color:var(--nx-muted)]">Nicht verknüpft</span>
                    @endforelse

                    @can('update', $client)
                        <button type="button" wire:click="startLinking({{ $client->id }})" class="text-xs text-[color:var(--nx-muted)] hover:text-[color:var(--nx-text)] underline">
                            {{ $nodes->isEmpty() ? 'Mit Knoten verknüpfen' : 'Umhängen' }}
                        </button>
                        @if($nodes->isNotEmpty())
                            <button type="button" wire:click="unlinkClient({{ $client->id }})" wire:confirm="Verknüpfung mit dem Knoten lösen?" class="text-xs text-[color:var(--nx-muted)] hover:text-[color:var(--nx-danger)] underline">Lösen</button>
                        @endif
                    @endcan
                </div>

                @if($linkingClientId === $client->id)
                    <div class="mt-2 rounded-md border border-[color:var(--nx-line)] p-2">
                        <div class="flex items-center gap-2 mb-1">
                            <input type="text" wire:model.live.debounce.300ms="linkSearch" placeholder="Knoten suchen …"
                                   class="w-full rounded border border-[color:var(--nx-line)] bg-transparent px-2 py-1 text-sm text-[color:var(--nx-text)]" />
                            <x-nx-button variant="ghost" size="sm" wire:click="cancelLinking">Abbrechen</x-nx-button>
                        </div>
                        @forelse($linkCandidates as $candidate)
                            <button type="button" wire:key="cand-{{ $candidate['id'] }}" wire:click="linkTo({{ $candidate['id'] }})"
                                    class="flex w-full items-center gap-2 rounded px-2 py-1 text-left text-sm hover:bg-[color:var(--nx-hover)]">
                                <span class="truncate">{{ $candidate['name'] }}</span>
                                @if($candidate['type'])<span class="ml-auto text-xs text-[color:var(--nx-muted)]">{{ $candidate['type'] }}</span>@endif
                            </button>
                        @empty
                            <div class="px-2 py-1 text-sm text-[color:var(--nx-muted)]">Keine passenden Knoten (Schreibrecht erforderlich).</div>
                        @endforelse
                    </div>
                @endif
            </x-nx-property-row>
            <x-nx-property-row icon="heroicon-o-document-duplicate" label="Vorlage">{{ $client->template?->name ?? '–' }}</x-nx-property-row>
            <x-nx-property-row icon="heroicon-o-user" label="Verantwortlich">{{ $client->owner?->name ?? '–' }}</x-nx-property-row>
            <x-nx-property-row icon="heroicon-o-cpu-chip" label="Verantwortlicher Agent">{{ $client->responsibleAgent?->name ?? '–' }}</x-nx-property-row>
        </x-nx-card>

        {{-- Beziehungsnetz: wer bei uns mit wem beim Kunden in Beziehung steht --}}
        <x-nx-section icon="heroicon-o-share" title="Beziehungsnetz" description="Wer bei uns mit wem beim Kunden in Beziehung steht — mit Verantwortlichem je Beziehung.">
            <x-nx-card flush>
                @forelse($relationships as $rel)
                    <div wire:key="rel-{{ $rel->id }}" class="group flex items-center gap-3 border-b border-[color:var(--nx-line)] px-4 py-3 last:border-b-0">
                        <div class="min-w-0 flex-1 text-sm">
                            <div class="truncate text-[color:var(--nx-text)]">
                                {{ $rel->internalUser?->name ?? '–' }}
                                <span class="text-[color:var(--nx-muted)]">↔</span>
                                {{ $rel->customer_name }}
                                @if($rel->customer_role)<span class="text-xs text-[color:var(--nx-muted)]">({{ $rel->customer_role }})</span>@endif
                            </div>
                            <div class="text-xs text-[color:var(--nx-muted)]">
                                Verantwortlich: {{ $rel->responsible?->name ?? '–' }}
                                @if($rel->notes) · {{ \Illuminate\Support\Str::limit($rel->notes, 80) }}@endif
                            </div>
                        </div>
                        @can('update', $client)
                            <div class="flex gap-2 opacity-0 group-hover:opacity-100">
                                <button type="button" wire:click="openRelationship({{ $rel->id }})" class="text-xs text-[color:var(--nx-muted)] hover:text-[color:var(--nx-text)] underline">Bearbeiten</button>
                                <button type="button" wire:click="removeRelationship({{ $rel->id }})" wire:confirm="Beziehung entfernen?" class="text-xs text-[color:var(--nx-muted)] hover:text-[color:var(--nx-danger)] underline">Entfernen</button>
                            </div>
                        @endcan
                    </div>
                @empty
                    <x-nx-empty icon="heroicon-o-share">Noch keine Beziehungen erfasst.</x-nx-empty>
                @endforelse
            </x-nx-card>
            @can('update', $client)
                <div class="mt-2">
                    <x-nx-button variant="secondary" size="sm" wire:click="openRelationship">Beziehung hinzufügen</x-nx-button>
                </div>
            @endcan
        </x-nx-section>

        {{-- Touchpoints: geplante und erfolgte Kontaktpunkte (Jahresmeeting wiederkehrend) --}}
        <x-nx-section icon="heroicon-o-chat-bubble-left-right" title="Touchpoints" description="Geplante und erfolgte Kontaktpunkte mit dem Kunden.">
            @if($dueTouchpointCount > 0)
                <x-nx-callout variant="warning" class="mb-2">{{ $dueTouchpointCount }} {{ $dueTouchpointCount === 1 ? 'Touchpoint ist' : 'Touchpoints sind' }} fällig.</x-nx-callout>
            @endif
            <x-nx-card flush>
                @forelse($touchpoints as $tp)
                    <div wire:key="tp-{{ $tp->id }}" class="group flex items-center gap-3 border-b border-[color:var(--nx-line)] px-4 py-3 last:border-b-0">
                        <div class="min-w-0 flex-1 text-sm">
                            <div class="truncate {{ $tp->isDone() ? 'text-[color:var(--nx-muted)] line-through' : 'text-[color:var(--nx-text)]' }}">{{ $tp->title }}</div>
                            <div class="text-xs {{ $tp->isDue() ? 'text-[color:var(--nx-danger)]' : 'text-[color:var(--nx-muted)]' }}">
                                {{ $tp->scheduled_on?->format('d.m.Y') }} · {{ \Platform\ClientsForLife\Models\ClientsForLifeTouchpoint::TYPES[$tp->type] ?? $tp->type }}
                                @if($tp->recurrence_months) · alle {{ $tp->recurrence_months }} Monate @endif
                                · Verantwortlich: {{ $tp->responsible?->name ?? '–' }}
                                @if($tp->isDone()) · erledigt {{ $tp->done_at->format('d.m.Y') }} @endif
                            </div>
                        </div>
                        @can('update', $client)
                            <div class="flex gap-2 opacity-0 group-hover:opacity-100">
                                @unless($tp->isDone())
                                    <button type="button" wire:click="completeTouchpoint({{ $tp->id }})" class="text-xs text-[color:var(--nx-muted)] hover:text-[color:var(--nx-text)] underline">Erledigt</button>
                                @endunless
                                <button type="button" wire:click="openTouchpoint({{ $tp->id }})" class="text-xs text-[color:var(--nx-muted)] hover:text-[color:var(--nx-text)] underline">Bearbeiten</button>
                                <button type="button" wire:click="removeTouchpoint({{ $tp->id }})" wire:confirm="Touchpoint entfernen?" class="text-xs text-[color:var(--nx-muted)] hover:text-[color:var(--nx-danger)] underline">Entfernen</button>
                            </div>
                        @endcan
                    </div>
                @empty
                    <x-nx-empty icon="heroicon-o-chat-bubble-left-right">Noch keine Touchpoints geplant.</x-nx-empty>
                @endforelse
            </x-nx-card>
            @can('update', $client)
                <div class="mt-2">
                    <x-nx-button variant="secondary" size="sm" wire:click="openTouchpoint">Touchpoint hinzufügen</x-nx-button>
                </div>
            @endcan
        </x-nx-section>

        <x-nx-section icon="heroicon-o-heart" title="Gesundheitscheck" description="Zustand der Kundenbeziehung entlang der vier Fragen, regelmäßig bewertet.">
            <x-nx-card flush>
                @forelse($healthChecks as $hc)
                    <div wire:key="hc-{{ $hc->id }}" class="group border-b border-[color:var(--nx-line)] px-4 py-3 last:border-b-0">
                        <div class="flex items-center gap-3">
                            <div class="min-w-0 flex-1 text-sm">
                                <span class="text-[color:var(--nx-text)]">{{ $hc->checked_on?->format('d.m.Y') }}</span>
                                <span class="{{ $hc->needsAttention() ? 'text-[color:var(--nx-danger)]' : 'text-[color:var(--nx-muted)]' }}"> · {{ \Platform\ClientsForLife\Models\ClientsForLifeHealthCheck::RESULTS[$hc->result] ?? $hc->result }}</span>
                                <span class="text-xs text-[color:var(--nx-muted)]"> · {{ $hc->checkedBy?->name ?? '–' }}@if($hc->measure_task_id) · Maßnahme: Aufgabe #{{ $hc->measure_task_id }}@endif</span>
                            </div>
                            @can('update', $client)
                                <button type="button" wire:click="removeHealthCheck({{ $hc->id }})" wire:confirm="Gesundheitscheck entfernen?" class="text-xs text-[color:var(--nx-muted)] opacity-0 group-hover:opacity-100 hover:text-[color:var(--nx-danger)] underline">Entfernen</button>
                            @endcan
                        </div>
                        <dl class="mt-1 space-y-0.5 text-xs text-[color:var(--nx-muted)]">
                            @foreach(\Platform\ClientsForLife\Models\ClientsForLifeHealthCheck::QUESTIONS as $field => $question)
                                @if($hc->{$field})<div><dt class="inline">{{ $question }}</dt> <dd class="inline text-[color:var(--nx-text)]">{{ $hc->{$field} }}</dd></div>@endif
                            @endforeach
                        </dl>
                    </div>
                @empty
                    <x-nx-empty icon="heroicon-o-heart">Noch kein Gesundheitscheck durchgeführt.</x-nx-empty>
                @endforelse
            </x-nx-card>
            @can('update', $client)
                <div class="mt-2">
                    <x-nx-button variant="secondary" size="sm" wire:click="openHealthCheck">Gesundheitscheck durchführen</x-nx-button>
                </div>
            @endcan
        </x-nx-section>

        <x-nx-section icon="heroicon-o-calendar" title="Jahresmeeting" description="Jährliches Treffen zur Rückschau und Vorausplanung mit dem Kunden.">
            <x-nx-card><x-nx-empty icon="heroicon-o-calendar">Noch kein Jahresmeeting — dieser Bereich folgt in einem eigenen Board.</x-nx-empty></x-nx-card>
        </x-nx-section>
    </x-ui-page-container>

    {{-- Bearbeiten --}}
    <x-nx-modal wire:model="showEdit" size="md">
        <x-slot name="header">Clients-for-Life-Instanz bearbeiten</x-slot>
        <div class="space-y-4">
            <x-nx-input-text name="form.title" label="Titel" wire:model="form.title" required />
            <x-nx-input-textarea name="form.description" label="Beschreibung" wire:model="form.description" rows="3" />
            <div>
                <label class="mb-1 block text-sm text-[color:var(--nx-text)]">Verantwortlich</label>
                <select wire:model="form.owner_user_id" class="w-full rounded border border-[color:var(--nx-line)] bg-transparent px-2 py-1.5 text-sm text-[color:var(--nx-text)]">
                    <option value="">–</option>
                    @foreach($teamUsers as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
                </select>
            </div>
        </div>
        <x-slot name="footer">
            <div class="flex justify-end gap-3">
                <x-nx-button variant="ghost" wire:click="$set('showEdit', false)">Abbrechen</x-nx-button>
                <x-nx-button variant="primary" wire:click="save">Speichern</x-nx-button>
            </div>
        </x-slot>
    </x-nx-modal>
    {{-- Beziehung anlegen/bearbeiten --}}
    <x-nx-modal wire:model="showRelationship" size="md">
        <x-slot name="header">{{ $editingRelationshipId ? 'Beziehung bearbeiten' : 'Beziehung hinzufügen' }}</x-slot>
        <div class="space-y-4">
            <div>
                <label class="mb-1 block text-sm text-[color:var(--nx-text)]">Person bei uns</label>
                <select wire:model="relationshipForm.internal_user_id" class="w-full rounded border border-[color:var(--nx-line)] bg-transparent px-2 py-1.5 text-sm text-[color:var(--nx-text)]">
                    <option value="">–</option>
                    @foreach($teamUsers as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
                </select>
                @error('relationshipForm.internal_user_id')<p class="mt-1 text-xs text-[color:var(--nx-danger)]">{{ $message }}</p>@enderror
            </div>
            <x-nx-input-text name="relationshipForm.customer_name" label="Person beim Kunden" wire:model="relationshipForm.customer_name" required />
            <x-nx-input-text name="relationshipForm.customer_role" label="Rolle beim Kunden" wire:model="relationshipForm.customer_role" />
            <div>
                <label class="mb-1 block text-sm text-[color:var(--nx-text)]">Verantwortlich für die Beziehung</label>
                <select wire:model="relationshipForm.responsible_user_id" class="w-full rounded border border-[color:var(--nx-line)] bg-transparent px-2 py-1.5 text-sm text-[color:var(--nx-text)]">
                    <option value="">Wie „Person bei uns“</option>
                    @foreach($teamUsers as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
                </select>
            </div>
            <x-nx-input-textarea name="relationshipForm.notes" label="Notizen" wire:model="relationshipForm.notes" rows="2" />
        </div>
        <x-slot name="footer">
            <div class="flex justify-end gap-3">
                <x-nx-button variant="ghost" wire:click="$set('showRelationship', false)">Abbrechen</x-nx-button>
                <x-nx-button variant="primary" wire:click="saveRelationship">Speichern</x-nx-button>
            </div>
        </x-slot>
    </x-nx-modal>
    {{-- Touchpoint anlegen/bearbeiten --}}
    <x-nx-modal wire:model="showTouchpoint" size="md">
        <x-slot name="header">{{ $editingTouchpointId ? 'Touchpoint bearbeiten' : 'Touchpoint hinzufügen' }}</x-slot>
        <div class="space-y-4">
            <div>
                <label class="mb-1 block text-sm text-[color:var(--nx-text)]">Art</label>
                <select wire:model="touchpointForm.type" class="w-full rounded border border-[color:var(--nx-line)] bg-transparent px-2 py-1.5 text-sm text-[color:var(--nx-text)]">
                    @foreach(\Platform\ClientsForLife\Models\ClientsForLifeTouchpoint::TYPES as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                </select>
            </div>
            <x-nx-input-text name="touchpointForm.title" label="Titel" wire:model="touchpointForm.title" required />
            @error('touchpointForm.title')<p class="mt-1 text-xs text-[color:var(--nx-danger)]">{{ $message }}</p>@enderror
            <x-nx-input-text name="touchpointForm.scheduled_on" type="date" label="Termin" wire:model="touchpointForm.scheduled_on" required />
            <x-nx-input-text name="touchpointForm.recurrence_months" type="number" label="Wiederholen alle … Monate (Jahresmeeting: 12, leer = einmalig)" wire:model="touchpointForm.recurrence_months" />
            <div>
                <label class="mb-1 block text-sm text-[color:var(--nx-text)]">Verantwortlich</label>
                <select wire:model="touchpointForm.responsible_user_id" class="w-full rounded border border-[color:var(--nx-line)] bg-transparent px-2 py-1.5 text-sm text-[color:var(--nx-text)]">
                    <option value="">Wie Verantwortlicher der Instanz</option>
                    @foreach($teamUsers as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
                </select>
            </div>
            <x-nx-input-textarea name="touchpointForm.notes" label="Notizen" wire:model="touchpointForm.notes" rows="2" />
        </div>
        <x-slot name="footer">
            <div class="flex justify-end gap-3">
                <x-nx-button variant="ghost" wire:click="$set('showTouchpoint', false)">Abbrechen</x-nx-button>
                <x-nx-button variant="primary" wire:click="saveTouchpoint">Speichern</x-nx-button>
            </div>
        </x-slot>
    </x-nx-modal>
    {{-- Gesundheitscheck durchführen --}}
    <x-nx-modal wire:model="showHealthCheck" size="md">
        <x-slot name="header">Gesundheitscheck durchführen</x-slot>
        <div class="space-y-4">
            <x-nx-input-text name="healthCheckForm.checked_on" type="date" label="Datum" wire:model="healthCheckForm.checked_on" required />
            @foreach(\Platform\ClientsForLife\Models\ClientsForLifeHealthCheck::QUESTIONS as $field => $question)
                <x-nx-input-textarea name="healthCheckForm.{{ $field }}" label="{{ $question }}" wire:model="healthCheckForm.{{ $field }}" rows="2" />
            @endforeach
            @error('healthCheckForm.goal')<p class="mt-1 text-xs text-[color:var(--nx-danger)]">{{ $message }}</p>@enderror
            <div>
                <label class="mb-1 block text-sm text-[color:var(--nx-text)]">Ergebnis</label>
                <select wire:model="healthCheckForm.result" class="w-full rounded border border-[color:var(--nx-line)] bg-transparent px-2 py-1.5 text-sm text-[color:var(--nx-text)]">
                    @foreach(\Platform\ClientsForLife\Models\ClientsForLifeHealthCheck::RESULTS as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                </select>
                <p class="mt-1 text-xs text-[color:var(--nx-muted)]">Bei „Auffällig“ entsteht automatisch eine Maßnahme als Aufgabe für den Verantwortlichen.</p>
            </div>
        </div>
        <x-slot name="footer">
            <div class="flex justify-end gap-3">
                <x-nx-button variant="ghost" wire:click="$set('showHealthCheck', false)">Abbrechen</x-nx-button>
                <x-nx-button variant="primary" wire:click="saveHealthCheck">Speichern</x-nx-button>
            </div>
        </x-slot>
    </x-nx-modal>
</x-ui-page>
