<?php

namespace Platform\ClientsForLife\Tools;

use Platform\ClientsForLife\Exceptions\ClientsForLifeException;
use Platform\ClientsForLife\Services\ClientsForLifeService;
use Platform\ClientsForLife\Tools\Concerns\HandlesClientsForLife;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;

class ListClientsForLifeTouchpointsTool implements ToolContract, ToolMetadataContract
{
    use HandlesClientsForLife;

    public function getName(): string
    {
        return 'clients-for-life.touchpoints.GET';
    }

    public function getDescription(): string
    {
        return 'GET /clients-for-life/{clients_for_life_id}/touchpoints - Listet die Touchpoints (Kontaktpunkte wie Jahresmeeting, Frühwarnbesuch) einer Instanz nach Termin. only_due=true zeigt nur FÄLLIGE (offen, Termin heute oder früher). include_done=false blendet erledigte aus. Pflicht: clients_for_life_id.';
    }

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => array_merge([
                'clients_for_life_id' => ['type' => 'integer', 'description' => 'ID der Clients-for-Life-Instanz (ERFORDERLICH).'],
                'team_id' => ['type' => 'integer', 'description' => 'Optional: Team-ID (Default: aktuelles Team).'],
                'only_due' => ['type' => 'boolean', 'description' => 'Nur fällige Touchpoints (offen, Termin heute oder früher).'],
                'include_done' => ['type' => 'boolean', 'description' => 'Erledigte mit ausgeben (Default true).']
            ], []),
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
            $service = app(ClientsForLifeService::class);
            $items = $service->listTouchpoints($client, (bool) ($arguments['only_due'] ?? false), (bool) ($arguments['include_done'] ?? true));

            return ToolResult::success([
                'clients_for_life_id' => $client->id,
                'touchpoints' => $items->map(fn ($t) => $this->touchpointToArray($t))->all(),
                'total' => $items->count(),
                'due' => $items->filter(fn ($t) => $t->isDue())->count(),
            ]);
        } catch (ClientsForLifeException $e) {
            return ToolResult::error($e->errorCode, $e->getMessage());
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler bei Touchpoints: ' . $e->getMessage());
        }
    }

    public function getMetadata(): array
    {
        return $this->toolMetadata('query', ['touchpoints', 'list'], true, 'safe', true);
    }
}
