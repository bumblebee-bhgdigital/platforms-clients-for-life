<?php

namespace Platform\ClientsForLife\Tools;

use Platform\ClientsForLife\Exceptions\ClientsForLifeException;
use Platform\ClientsForLife\Services\ClientsForLifeService;
use Platform\ClientsForLife\Tools\Concerns\HandlesClientsForLife;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;

class CreateClientsForLifeRelationshipTool implements ToolContract, ToolMetadataContract
{
    use HandlesClientsForLife;

    public function getName(): string
    {
        return 'clients-for-life.relationships.POST';
    }

    public function getDescription(): string
    {
        return 'POST /clients-for-life/{clients_for_life_id}/relationships - Legt eine Beziehung im Beziehungsnetz an: Person bei uns (internal_user_id) ↔ Person beim Kunden (customer_name, customer_role). Pflicht: clients_for_life_id, internal_user_id, customer_name. Verantwortlicher für die Beziehung: responsible_user_id (Default: internal_user_id). Den Verantwortlichen der ganzen Instanz setzt clients-for-life.clients.PUT (owner_user_id).';
    }

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => array_merge([
                'clients_for_life_id' => ['type' => 'integer', 'description' => 'ID der Clients-for-Life-Instanz (ERFORDERLICH).'],
                'team_id' => ['type' => 'integer', 'description' => 'Optional: Team-ID (Default: aktuelles Team).'],
            ], $this->relationshipFieldSchema()),
            'required' => ['clients_for_life_id', 'internal_user_id', 'customer_name'],
        ];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        try {
            ['client' => $client, 'error' => $error] = $this->loadClientFor($arguments, $context, 'update');
            if ($error) {
                return $error;
            }
            $rel = app(ClientsForLifeService::class)->addRelationship($client, $arguments);
            $rel->load(['internalUser:id,name', 'responsible:id,name']);

            return ToolResult::success([
                'relationship' => $this->relationshipToArray($rel),
                'message' => "Beziehung #{$rel->id} zu '{$rel->customer_name}' angelegt.",
            ]);
        } catch (ClientsForLifeException $e) {
            return ToolResult::error($e->errorCode, $e->getMessage());
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler im Beziehungsnetz: ' . $e->getMessage());
        }
    }

    public function getMetadata(): array
    {
        return $this->toolMetadata('action', ['relationships', 'create'], false, 'write', false);
    }
}
