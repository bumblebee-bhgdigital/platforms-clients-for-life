<?php

namespace Platform\ClientsForLife\Tools\Concerns;

use Illuminate\Support\Facades\Gate;
use Platform\ClientsForLife\Models\ClientsForLife;
use Platform\ClientsForLife\Models\ClientsForLifeTemplate;
use Platform\ClientsForLife\Services\ClientsForLifeService;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolResult;
use Platform\Core\Models\Team;
use Platform\Organization\Models\OrganizationEntity;

/** Gemeinsame Helfer der clients-for-life.clients.*-Tools (Team-Auflösung, Serialisierung, Knoten-Schreibrecht). */
trait HandlesClientsForLife
{
    /** @return array{team: Team|null, error: ToolResult|null} */
    protected function resolveTeam(array $arguments, ToolContext $context): array
    {
        if (! $context->user) {
            return ['team' => null, 'error' => ToolResult::error('AUTH_ERROR', 'Kein User im Kontext gefunden.')];
        }

        $teamId = $arguments['team_id'] ?? null;
        if ($teamId === 0 || $teamId === '0') {
            $teamId = null;
        }
        $teamId = $teamId ?: $context->team?->id;
        if (! $teamId) {
            return ['team' => null, 'error' => ToolResult::error('MISSING_TEAM', 'Kein Team angegeben und kein Team im Kontext. Nutze "core.teams.GET".')];
        }

        $team = $context->user->teams()->where('teams.id', (int) $teamId)->first();
        if (! $team) {
            return ['team' => null, 'error' => ToolResult::error('ACCESS_DENIED', "Kein Zugriff auf Team {$teamId}. Nutze 'core.teams.GET'.")];
        }

        return ['team' => $team, 'error' => null];
    }

    /**
     * Darf der User an diesen Knoten verknüpfen? Gleiche Regel wie die Terminal-App "Verknüpfungen":
     * Entity muss im Schreib-Reichweitenbereich des Users liegen (Core-Graph, kein eigenes Rollensystem).
     */
    protected function canWriteEntity(ToolContext $context, int $entityId): bool
    {
        if (! class_exists(\Platform\Organization\Authz\DimensionLinkAuthorizer::class)) {
            return false;
        }

        return in_array($entityId, (new \Platform\Organization\Authz\DimensionLinkAuthorizer())->writableEntityIds($context->user), true)
            && OrganizationEntity::whereKey($entityId)->exists();
    }

    protected function authorizeModel(ToolContext $context, string $ability, ClientsForLife|ClientsForLifeTemplate $model): ?ToolResult
    {
        return Gate::forUser($context->user)->allows($ability, $model)
            ? null
            : ToolResult::error('ACCESS_DENIED', "Keine Berechtigung ({$ability}) für #{$model->id}.");
    }

    /** @return array<string,mixed> */
    protected function clientToArray(ClientsForLife $client): array
    {
        $nodeIds = app(ClientsForLifeService::class)->nodeIds($client);
        $names = $nodeIds === [] ? collect() : OrganizationEntity::whereIn('id', $nodeIds)->pluck('name', 'id');

        return [
            'id' => $client->id,
            'uuid' => $client->uuid,
            'team_id' => $client->team_id,
            'title' => $client->title,
            'description' => $client->description,
            'structure' => $client->structure,
            'status' => $client->status?->value,
            'status_label' => $client->status?->label(),
            'template_id' => $client->template_id,
            'owner_user_id' => $client->owner_user_id,
            'responsible_agent_user_id' => $client->responsible_agent_user_id,
            'created_by_user_id' => $client->created_by_user_id,
            'nodes' => array_map(fn ($id) => ['entity_id' => $id, 'entity_name' => $names[$id] ?? null], $nodeIds),
            'created_at' => $client->created_at?->toIso8601String(),
            'updated_at' => $client->updated_at?->toIso8601String(),
        ];
    }

    /** @return array<string,mixed> */
    protected function templateToArray(ClientsForLifeTemplate $template): array
    {
        return [
            'id' => $template->id,
            'uuid' => $template->uuid,
            'team_id' => $template->team_id,
            'name' => $template->name,
            'description' => $template->description,
            'structure' => $template->structure,
            'created_by_user_id' => $template->created_by_user_id,
            'created_at' => $template->created_at?->toIso8601String(),
            'updated_at' => $template->updated_at?->toIso8601String(),
        ];
    }

    /** Schema-Property für die Vorlagen-Struktur (POST/PUT templates). */
    protected function structureSchema(): array
    {
        return [
            'type' => 'object',
            'description' => 'Struktur der Vorlage: {"sections":[{"key","label","type":"' . implode('|', ClientsForLifeService::SECTION_TYPES)
                . '","description"?,"fields"?:[{"key","label","type":"' . implode('|', ClientsForLifeService::FIELD_TYPES) . '","options"? (für select)}]}]}. null entfernt die Struktur.',
            'properties' => [
                'sections' => ['type' => 'array', 'items' => ['type' => 'object']],
            ],
        ];
    }

    /** Gemeinsame Property-Definitionen für POST/PUT der Instanz. */
    protected function clientFieldSchema(): array
    {
        return [
            'title' => ['type' => 'string', 'description' => 'Titel der Instanz (üblicherweise der Kundenname).'],
            'description' => ['type' => 'string', 'description' => 'Beschreibung der Kundenbeziehung.'],
            'owner_user_id' => ['type' => 'integer', 'description' => 'Verantwortlicher (User-ID, Mitglied des Teams). Default beim Anlegen: aufrufender User.'],
            'responsible_agent_user_id' => ['type' => 'integer', 'description' => 'Verantwortlicher Agent (User-ID eines Agent-Users, type ai_user).'],
        ];
    }


    /** @return array<string,mixed> */
    protected function relationshipToArray(\Platform\ClientsForLife\Models\ClientsForLifeRelationship $r): array
    {
        return [
            'id' => $r->id,
            'uuid' => $r->uuid,
            'clients_for_life_id' => $r->clients_for_life_id,
            'internal_user_id' => $r->internal_user_id,
            'internal_user_name' => $r->internalUser?->name,
            'customer_name' => $r->customer_name,
            'customer_role' => $r->customer_role,
            'customer_contact_id' => $r->customer_contact_id,
            'responsible_user_id' => $r->responsible_user_id,
            'responsible_user_name' => $r->responsible?->name,
            'notes' => $r->notes,
        ];
    }

    /** Instanz im Team laden + 'view'/'update' prüfen. @return array{client: ClientsForLife|null, error: ToolResult|null} */
    protected function loadClientFor(array $arguments, ToolContext $context, string $ability): array
    {
        ['team' => $team, 'error' => $error] = $this->resolveTeam($arguments, $context);
        if ($error) {
            return ['client' => null, 'error' => $error];
        }
        if (empty($arguments['clients_for_life_id'])) {
            return ['client' => null, 'error' => ToolResult::error('VALIDATION_ERROR', 'clients_for_life_id ist erforderlich.')];
        }
        $client = ClientsForLife::query()->where('team_id', $team->id)->find((int) $arguments['clients_for_life_id']);
        if (! $client) {
            return ['client' => null, 'error' => ToolResult::error('NOT_FOUND', 'Clients-for-Life-Instanz nicht gefunden.')];
        }

        return ['client' => $client, 'error' => $this->authorizeModel($context, $ability, $client)];
    }

    /** Schema-Properties der Beziehung (POST/PUT). */
    protected function relationshipFieldSchema(): array
    {
        return [
            'internal_user_id' => ['type' => 'integer', 'description' => 'Person bei uns (User-ID, Mitglied des Teams).'],
            'customer_name' => ['type' => 'string', 'description' => 'Person beim Kunden (Name).'],
            'customer_role' => ['type' => 'string', 'description' => 'Rolle der Kundenperson (z. B. Geschäftsführung, Einkauf).'],
            'customer_contact_id' => ['type' => 'integer', 'description' => 'Optional: ID eines CRM-Kontakts (lose Referenz).'],
            'responsible_user_id' => ['type' => 'integer', 'description' => 'Verantwortlicher für die Beziehung (User-ID). Default beim Anlegen: internal_user_id.'],
            'notes' => ['type' => 'string', 'description' => 'Notizen zur Beziehung.'],
        ];
    }


    /** @return array<string,mixed> */
    protected function touchpointToArray(\Platform\ClientsForLife\Models\ClientsForLifeTouchpoint $t): array
    {
        return [
            'id' => $t->id,
            'uuid' => $t->uuid,
            'clients_for_life_id' => $t->clients_for_life_id,
            'type' => $t->type,
            'type_label' => \Platform\ClientsForLife\Models\ClientsForLifeTouchpoint::TYPES[$t->type] ?? $t->type,
            'title' => $t->title,
            'scheduled_on' => $t->scheduled_on?->toDateString(),
            'done_at' => $t->done_at?->toIso8601String(),
            'is_done' => $t->isDone(),
            'is_due' => $t->isDue(),
            'recurrence_months' => $t->recurrence_months,
            'responsible_user_id' => $t->responsible_user_id,
            'responsible_user_name' => $t->responsible?->name,
            'notes' => $t->notes,
        ];
    }

    /** Schema-Properties des Touchpoints (POST/PUT). */
    protected function touchpointFieldSchema(): array
    {
        return [
            'type' => ['type' => 'string', 'enum' => array_keys(\Platform\ClientsForLife\Models\ClientsForLifeTouchpoint::TYPES), 'description' => 'Art: annual_meeting (Jahresmeeting, Default jährlich wiederkehrend), early_warning_visit (Frühwarnbesuch), call, visit, other (Default).'],
            'title' => ['type' => 'string', 'description' => 'Titel des Touchpoints.'],
            'scheduled_on' => ['type' => 'string', 'description' => 'Termin (Datum YYYY-MM-DD).'],
            'recurrence_months' => ['type' => 'integer', 'description' => 'Optional: wiederkehrend alle N Monate (Jahresmeeting: 12). Beim Erledigen entsteht der nächste Termin automatisch.'],
            'responsible_user_id' => ['type' => 'integer', 'description' => 'Verantwortlicher (User-ID, Teammitglied). Default beim Anlegen: Verantwortlicher der Instanz.'],
            'notes' => ['type' => 'string', 'description' => 'Notizen.'],
        ];
    }

    /** @return array<string,mixed> */
    protected function healthCheckToArray(\Platform\ClientsForLife\Models\ClientsForLifeHealthCheck $c): array
    {
        return [
            'id' => $c->id,
            'uuid' => $c->uuid,
            'clients_for_life_id' => $c->clients_for_life_id,
            'checked_on' => $c->checked_on?->toDateString(),
            'result' => $c->result,
            'result_label' => \Platform\ClientsForLife\Models\ClientsForLifeHealthCheck::RESULTS[$c->result] ?? $c->result,
            'goal' => $c->goal,
            'observation' => $c->observation,
            'obstacle' => $c->obstacle,
            'local_solution' => $c->local_solution,
            'system_support' => $c->system_support,
            'measure_task_id' => $c->measure_task_id,
            'checked_by_user_id' => $c->checked_by_user_id,
            'checked_by_user_name' => $c->checkedBy?->name,
        ];
    }

    /** Schema-Properties des Gesundheitschecks (POST). */
    protected function healthCheckFieldSchema(): array
    {
        return [
            'result' => ['type' => 'string', 'enum' => array_keys(\Platform\ClientsForLife\Models\ClientsForLifeHealthCheck::RESULTS), 'description' => 'Ergebnis: ok (in Ordnung) oder attention (auffällig, erzeugt eine Maßnahme als Planner-Aufgabe).'],
            'checked_on' => ['type' => 'string', 'description' => 'Datum des Checks (YYYY-MM-DD). Default: heute.'],
            'goal' => ['type' => 'string', 'description' => 'Frage 1: Was wollten wir mit dem Kunden erreichen?'],
            'observation' => ['type' => 'string', 'description' => 'Frage 2: Was beobachten wir tatsächlich?'],
            'obstacle' => ['type' => 'string', 'description' => 'Frage 3: Was hindert uns momentan?'],
            'local_solution' => ['type' => 'string', 'description' => 'Frage 4a: Was können wir selbst lösen?'],
            'system_support' => ['type' => 'string', 'description' => 'Frage 4b: Wobei brauchen wir das Gesamtsystem?'],
        ];
    }

    /** @return array<string,mixed> */
    protected function toolMetadata(string $category, array $tags, bool $readOnly, string $risk, bool $idempotent): array
    {
        return [
            'category' => $category,
            'tags' => array_merge(['clients-for-life'], $tags),
            'read_only' => $readOnly,
            'requires_auth' => true,
            'requires_team' => false,
            'risk_level' => $risk,
            'idempotent' => $idempotent,
        ];
    }
}
