<?php

namespace Platform\ClientsForLife\Tools;

use Platform\ClientsForLife\Exceptions\ClientsForLifeException;
use Platform\ClientsForLife\Services\ClientsForLifeService;
use Platform\ClientsForLife\Tools\Concerns\HandlesClientsForLife;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;

class DeleteClientsForLifeTouchpointTool implements ToolContract, ToolMetadataContract
{
    use HandlesClientsForLife;

    public function getName(): string
    {
        return 'clients-for-life.touchpoints.DELETE';
    }

    public function getDescription(): string
    {
        return 'DELETE /clients-for-life/{clients_for_life_id}/touchpoints/{id} - Entfernt einen Touchpoint (Soft-Delete). Pflicht: clients_for_life_id, id.';
    }

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => array_merge([
                'clients_for_life_id' => ['type' => 'integer', 'description' => 'ID der Clients-for-Life-Instanz (ERFORDERLICH).'],
                'team_id' => ['type' => 'integer', 'description' => 'Optional: Team-ID (Default: aktuelles Team).'],
                'id' => ['type' => 'integer', 'description' => 'ID des Touchpoints (ERFORDERLICH).'],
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
            $t = $service->findTouchpoint($client, (int) ($arguments['id'] ?? 0));
            $service->removeTouchpoint($t);

            return ToolResult::success(['id' => $t->id, 'message' => "Touchpoint #{$t->id} entfernt (Soft-Delete)."]);
        } catch (ClientsForLifeException $e) {
            return ToolResult::error($e->errorCode, $e->getMessage());
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler bei Touchpoints: ' . $e->getMessage());
        }
    }

    public function getMetadata(): array
    {
        return $this->toolMetadata('action', ['touchpoints', 'delete'], false, 'destructive', false);
    }
}
