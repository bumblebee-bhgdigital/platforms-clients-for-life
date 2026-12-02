<?php

namespace Platform\ClientsForLife\Tools;

use Platform\ClientsForLife\Exceptions\ClientsForLifeException;
use Platform\ClientsForLife\Services\ClientsForLifeService;
use Platform\ClientsForLife\Tools\Concerns\HandlesClientsForLife;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;

class ListClientsForLifeRelationshipsTool implements ToolContract, ToolMetadataContract
{
    use HandlesClientsForLife;

    public function getName(): string
    {
        return 'clients-for-life.relationships.GET';
    }

    public function getDescription(): string
    {
        return 'GET /clients-for-life/{clients_for_life_id}/relationships - Listet das Beziehungsnetz einer Instanz: wer bei uns steht mit wem beim Kunden in Beziehung, inkl. Verantwortlichem je Beziehung. Pflicht: clients_for_life_id.';
    }

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'clients_for_life_id' => ['type' => 'integer', 'description' => 'ID der Clients-for-Life-Instanz (ERFORDERLICH).'],
                'team_id' => ['type' => 'integer', 'description' => 'Optional: Team-ID (Default: aktuelles Team).'],
            ],
            'required' => ['clients_for_life_id'],
        ];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        try {
            ['client' => $client, 'error' => $error] = $this->loadClientFor($arguments, $context, 'view');
            if ($error) {
                return $error;
            }
            $items = app(ClientsForLifeService::class)->listRelationships($client);

            return ToolResult::success([
                'clients_for_life_id' => $client->id,
                'owner_user_id' => $client->owner_user_id,
                'relationships' => $items->map(fn ($r) => $this->relationshipToArray($r))->all(),
                'total' => $items->count(),
            ]);
        } catch (ClientsForLifeException $e) {
            return ToolResult::error($e->errorCode, $e->getMessage());
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler im Beziehungsnetz: ' . $e->getMessage());
        }
    }

    public function getMetadata(): array
    {
        return $this->toolMetadata('query', ['relationships', 'list'], true, 'safe', true);
    }
}
