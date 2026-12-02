<?php

namespace Platform\ClientsForLife\Tools;

use Platform\ClientsForLife\Exceptions\ClientsForLifeException;
use Platform\ClientsForLife\Services\ClientsForLifeService;
use Platform\ClientsForLife\Tools\Concerns\HandlesClientsForLife;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;

class CompleteClientsForLifeTouchpointTool implements ToolContract, ToolMetadataContract
{
    use HandlesClientsForLife;

    public function getName(): string
    {
        return 'clients-for-life.touchpoints.COMPLETE';
    }

    public function getDescription(): string
    {
        return 'POST /clients-for-life/{clients_for_life_id}/touchpoints/{id}/complete - Markiert einen Touchpoint als erledigt (optional mit Notiz). Ist er wiederkehrend (z. B. Jahresmeeting), wird der nächste Termin automatisch angelegt und in next ausgegeben. Erneutes Erledigen ist wirkungslos. Pflicht: clients_for_life_id, id.';
    }

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => array_merge([
                'clients_for_life_id' => ['type' => 'integer', 'description' => 'ID der Clients-for-Life-Instanz (ERFORDERLICH).'],
                'team_id' => ['type' => 'integer', 'description' => 'Optional: Team-ID (Default: aktuelles Team).'],
                'id' => ['type' => 'integer', 'description' => 'ID des Touchpoints (ERFORDERLICH).'],
                'notes' => ['type' => 'string', 'description' => 'Optional: Notiz zum Ergebnis (wird an die Notizen angehängt).']
            ], []),
            'required' => ['clients_for_life_id', 'id'],
        ];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        try {
            ['client' => $client, 'error' => $error] = $this->loadClientFor($arguments, $context, 'update');
            if ($error) {
                return $error;
            }
            $service = app(ClientsForLifeService::class);
            $result = $service->completeTouchpoint($service->findTouchpoint($client, (int) ($arguments['id'] ?? 0)), $arguments['notes'] ?? null);
            $result['touchpoint']->load('responsible:id,name');
            $result['next']?->load('responsible:id,name');

            return ToolResult::success([
                'touchpoint' => $this->touchpointToArray($result['touchpoint']),
                'next' => $result['next'] ? $this->touchpointToArray($result['next']) : null,
                'message' => "Touchpoint #{$result['touchpoint']->id} erledigt." . ($result['next'] ? " Nächster Termin: {$result['next']->scheduled_on->toDateString()}." : ''),
            ]);
        } catch (ClientsForLifeException $e) {
            return ToolResult::error($e->errorCode, $e->getMessage());
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler bei Touchpoints: ' . $e->getMessage());
        }
    }

    public function getMetadata(): array
    {
        return $this->toolMetadata('action', ['touchpoints', 'complete'], false, 'write', true);
    }
}
