<?php

namespace Platform\ClientsForLife\Tools;

use Platform\ClientsForLife\Exceptions\ClientsForLifeException;
use Platform\ClientsForLife\Services\ClientsForLifeService;
use Platform\ClientsForLife\Tools\Concerns\HandlesClientsForLife;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;

class UpdateClientsForLifeRelationshipTool implements ToolContract, ToolMetadataContract
{
    use HandlesClientsForLife;

    public function getName(): string
    {
        return 'clients-for-life.relationships.PUT';
    }

    public function getDescription(): string
    {
        return 'PUT /clients-for-life/{clients_for_life_id}/relationships/{id} - Ändert eine Beziehung (nur gesetzte Felder). Pflicht: clients_for_life_id, id.';
    }

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => array_merge([
                'id' => ['type' => 'integer', 'description' => 'ID der Beziehung (ERFORDERLICH).'],
                'clients_for_life_id' => ['type' => 'integer', 'description' => 'ID der Clients-for-Life-Instanz (ERFORDERLICH).'],
                'team_id' => ['type' => 'integer', 'description' => 'Optional: Team-ID (Default: aktuelles Team).'],
            ], $this->relationshipFieldSchema()),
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
            $rel = $service->findRelationship($client, (int) ($arguments['id'] ?? 0));
            $rel = $service->updateRelationship($rel, $arguments);
            $rel->load(['internalUser:id,name', 'responsible:id,name']);

            return ToolResult::success([
                'relationship' => $this->relationshipToArray($rel),
                'message' => "Beziehung #{$rel->id} aktualisiert.",
            ]);
        } catch (ClientsForLifeException $e) {
            return ToolResult::error($e->errorCode, $e->getMessage());
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler im Beziehungsnetz: ' . $e->getMessage());
        }
    }

    public function getMetadata(): array
    {
        return $this->toolMetadata('action', ['relationships', 'update'], false, 'write', true);
    }
}
