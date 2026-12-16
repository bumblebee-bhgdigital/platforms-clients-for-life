{{-- Eine Instanz in der Sidebar: Link zur Detailseite + Knoten-Verknüpfung läuft über die Organisation --}}
@props(['client', 'linked' => false])

@php
    $dot = match ($client->status->value) {
        'active' => 'bg-[var(--nx-success)]',
        default => 'bg-[var(--nx-muted)] opacity-40',
    };
@endphp

<div wire:key="cfl-row-{{ $client->id }}" class="group/row flex flex-col">
    <div class="flex items-center gap-1.5 py-0.5 pl-3 pr-1 text-[var(--nx-text)] hover:text-[var(--nx-accent)] transition">
        <span class="w-1.5 h-1.5 rounded-full flex-shrink-0 {{ $dot }}" title="{{ $client->status->label() }}"></span>
        <a href="{{ route('clients-for-life.clients.show', ['clientsForLife' => $client]) }}" wire:navigate
           title="{{ $client->title }} ({{ $client->status->label() }})"
           class="truncate text-[11px] flex-1 {{ $client->status->value === 'archived' ? 'opacity-60' : '' }}">{{ $client->title }}</a>
    </div>
</div>
