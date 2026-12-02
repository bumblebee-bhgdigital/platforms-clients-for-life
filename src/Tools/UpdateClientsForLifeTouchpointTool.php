<?php

namespace Platform\ClientsForLife\Tools;

use Platform\ClientsForLife\Exceptions\ClientsForLifeException;
use Platform\ClientsForLife\Services\ClientsForLifeService;
use Platform\ClientsForLife\Tools\Concerns\HandlesClientsForLife;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;

class UpdateClientsForLifeTouchpointTool implements ToolContract, ToolMetadataContract
{
    use HandlesClientsForLife;

    public function getName(): string
    {
        return 'clients-for-life.touchpoints.PUT';
    }

    public function getDescription(): string
    {
        return 'PUT /clients-for-life/{clients_for_life_id}/touchpoints/{id} - Ändert einen Touchpoint (nur gesetzte Felder), z. B. Termin verschieben. Zum Erledigen clients-for-life.touchpoints.COMPLETE nutzen. Pflicht: clients_for_life_id, id.';
    }

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => array_merge([
                'clients_for_life_id' => ['type' => 'integer', 'description' => 'ID der Clients-for-Life-Instanz (ERFORDERLICH).'],
                'team_id' => ['type' => 'integer', 'description' => 'Optional: Team-ID (Default: aktuelles Team).'],
                'id' => ['type' => 'integer', 'description' => 'ID des Touchpoints (ERFORDERLICH).'],
            ], array_merge([], $this->touchpointFieldSchema())),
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
            $t = $service->updateTouchpoint($service->findTouchpoint($client, (int) ($arguments['id'] ?? 0)), $arguments);
            $t->load('responsible:id,name');

            return ToolResult::success([
                'touchpoint' => $this->touchpointToArray($t),
                'message' => "Touchpoint #{$t->id} aktualisiert.",
            ]);
        } catch (ClientsForLifeException $e) {
            return ToolResult::error($e->errorCode, $e->getMessage());
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler bei Touchpoints: ' . $e->getMessage());
        }
    }

    public function getMetadata(): array
    {
        return $this->toolMetadata('action', ['touchpoints', 'update'], false, 'write', true);
    }
}
