<?php

namespace Platform\ClientsForLife\Tools;

use Platform\ClientsForLife\Exceptions\ClientsForLifeException;
use Platform\ClientsForLife\Services\ClientsForLifeService;
use Platform\ClientsForLife\Tools\Concerns\HandlesClientsForLife;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;

class DeleteClientsForLifeHealthCheckTool implements ToolContract, ToolMetadataContract
{
    use HandlesClientsForLife;

    public function getName(): string
    {
        return 'clients-for-life.health_checks.DELETE';
    }

    public function getDescription(): string
    {
        return 'DELETE /clients-for-life/{clients_for_life_id}/health-checks/{id} - Entfernt einen Gesundheitscheck aus dem Verlauf (Soft-Delete). Eine daraus entstandene Maßnahme bleibt bestehen. Pflicht: clients_for_life_id, id.';
    }

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'clients_for_life_id' => ['type' => 'integer', 'description' => 'ID der Clients-for-Life-Instanz (ERFORDERLICH).'],
                'team_id' => ['type' => 'integer', 'description' => 'Optional: Team-ID (Default: aktuelles Team).'],
                'id' => ['type' => 'integer', 'description' => 'ID des Gesundheitschecks (ERFORDERLICH).'],
            ],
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
            $c = $service->findHealthCheck($client, (int) ($arguments['id'] ?? 0));
            $service->removeHealthCheck($c);

            return ToolResult::success(['id' => $c->id, 'message' => "Gesundheitscheck #{$c->id} entfernt (Soft-Delete)."]);
        } catch (ClientsForLifeException $e) {
            return ToolResult::error($e->errorCode, $e->getMessage());
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler bei Gesundheitschecks: ' . $e->getMessage());
        }
    }

    public function getMetadata(): array
    {
        return $this->toolMetadata('action', ['health-checks', 'delete'], false, 'destructive', false);
    }
}
