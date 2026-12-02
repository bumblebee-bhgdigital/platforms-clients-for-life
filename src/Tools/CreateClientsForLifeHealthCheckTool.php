<?php

namespace Platform\ClientsForLife\Tools;

use Platform\ClientsForLife\Exceptions\ClientsForLifeException;
use Platform\ClientsForLife\Services\ClientsForLifeService;
use Platform\ClientsForLife\Tools\Concerns\HandlesClientsForLife;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;

class CreateClientsForLifeHealthCheckTool implements ToolContract, ToolMetadataContract
{
    use HandlesClientsForLife;

    public function getName(): string
    {
        return 'clients-for-life.health_checks.POST';
    }

    public function getDescription(): string
    {
        return 'POST /clients-for-life/{clients_for_life_id}/health-checks - Führt einen Gesundheitscheck mit den vier Fragen durch und speichert ihn im Verlauf. Pflicht: clients_for_life_id, result (ok|attention) und mindestens eine der Fragen. Bei result=attention entsteht automatisch eine Maßnahme als Planner-Aufgabe (measure_task_id).';
    }

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => array_merge([
                'clients_for_life_id' => ['type' => 'integer', 'description' => 'ID der Clients-for-Life-Instanz (ERFORDERLICH).'],
                'team_id' => ['type' => 'integer', 'description' => 'Optional: Team-ID (Default: aktuelles Team).'],
            ], $this->healthCheckFieldSchema()),
            'required' => ['clients_for_life_id', 'result'],
        ];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        try {
            ['client' => $client, 'error' => $error] = $this->loadClientFor($arguments, $context, 'update');
            if ($error) {
                return $error;
            }
            $r = app(ClientsForLifeService::class)->addHealthCheck($client, $arguments, $context->user);
            $r['check']->load('checkedBy:id,name');

            return ToolResult::success([
                'health_check' => $this->healthCheckToArray($r['check']),
                'measure_task_id' => $r['measure_task_id'],
                'message' => "Gesundheitscheck #{$r['check']->id} gespeichert ({$r['check']->result})"
                    . ($r['measure_task_id'] ? "; Maßnahme als Planner-Aufgabe #{$r['measure_task_id']} angelegt." : '.'),
            ]);
        } catch (ClientsForLifeException $e) {
            return ToolResult::error($e->errorCode, $e->getMessage());
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler bei Gesundheitschecks: ' . $e->getMessage());
        }
    }

    public function getMetadata(): array
    {
        return $this->toolMetadata('action', ['health-checks', 'create'], false, 'write', false);
    }
}
