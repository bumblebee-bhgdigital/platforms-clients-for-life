<?php

namespace Platform\ClientsForLife\Tools;

use Platform\ClientsForLife\Exceptions\ClientsForLifeException;
use Platform\ClientsForLife\Services\ClientsForLifeService;
use Platform\ClientsForLife\Tools\Concerns\HandlesClientsForLife;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;

class CreateClientsForLifeTouchpointTool implements ToolContract, ToolMetadataContract
{
    use HandlesClientsForLife;

    public function getName(): string
    {
        return 'clients-for-life.touchpoints.POST';
    }

    public function getDescription(): string
    {
        return 'POST /clients-for-life/{clients_for_life_id}/touchpoints - Legt einen Touchpoint an (geplanter Kontaktpunkt mit Termin). Pflicht: clients_for_life_id, title, scheduled_on. Jahresmeeting: type=annual_meeting (wiederkehrt automatisch alle 12 Monate; anderes Intervall über recurrence_months).';
    }

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => array_merge([
                'clients_for_life_id' => ['type' => 'integer', 'description' => 'ID der Clients-for-Life-Instanz (ERFORDERLICH).'],
                'team_id' => ['type' => 'integer', 'description' => 'Optional: Team-ID (Default: aktuelles Team).'],

            ], $this->touchpointFieldSchema()),
            'required' => ['clients_for_life_id', 'title', 'scheduled_on'],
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
            $t = $service->addTouchpoint($client, $arguments);
            $t->load('responsible:id,name');

            return ToolResult::success([
                'touchpoint' => $this->touchpointToArray($t),
                'message' => "Touchpoint #{$t->id} '{$t->title}' für {$t->scheduled_on->toDateString()} angelegt.",
            ]);
        } catch (ClientsForLifeException $e) {
            return ToolResult::error($e->errorCode, $e->getMessage());
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler bei Touchpoints: ' . $e->getMessage());
        }
    }

    public function getMetadata(): array
    {
        return $this->toolMetadata('action', ['touchpoints', 'create'], false, 'write', false);
    }
}
