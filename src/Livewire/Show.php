<?php

/**
 * Detailseite einer Clients-for-Life-Instanz: Stammdaten, Knoten-Verknüpfung (verknüpfen/umhängen/lösen),
 * Aktivieren/Archivieren und leere Platzhalter-Bereiche für Beziehungsnetz, Touchpoints, Gesundheitscheck
 * und Jahresmeeting (folgen in eigenen Boards).
 */

namespace Platform\ClientsForLife\Livewire;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Component;
use Platform\ClientsForLife\Enums\ClientsForLifeStatus;
use Platform\ClientsForLife\Exceptions\ClientsForLifeException;
use Platform\ClientsForLife\Livewire\Concerns\LinksClientsToNodes;
use Platform\ClientsForLife\Models\ClientsForLife;
use Platform\ClientsForLife\Models\ClientsForLifeRelationship;
use Platform\ClientsForLife\Services\ClientsForLifeService;
use Platform\Core\Livewire\Concerns\HasPageContext;
use Platform\Organization\Models\OrganizationEntity;

class Show extends Component
{
    use HasPageContext, LinksClientsToNodes;

    public ClientsForLife $clientsForLife;

    public bool $showEdit = false;
    public array $form = [];

    public bool $showRelationship = false;
    public ?int $editingRelationshipId = null;
    public array $relationshipForm = [];

    public bool $showTouchpoint = false;
    public ?int $editingTouchpointId = null;
    public array $touchpointForm = [];

    public bool $showHealthCheck = false;
    public array $healthCheckForm = [];

    public function mount(ClientsForLife $clientsForLife): void
    {
        Gate::authorize('view', $clientsForLife);
        $this->clientsForLife = $clientsForLife;
    }

    /**
     * Seitenkontext (Terminal/Kontext-Panel). Die Instanz hängt per HasEntityLinks an Knoten —
     * die App "Verknüpfungen" im Kontext-Panel ist damit automatisch verfügbar und nutzt dieselbe Bridge.
     */
    protected function pageContext(): ?Model
    {
        return $this->clientsForLife;
    }

    protected function pageContextOptions(): array
    {
        return [
            'subject' => $this->clientsForLife->title,
            'url' => route('clients-for-life.clients.show', $this->clientsForLife),
            'source' => 'clients-for-life.client.view',
            'capabilities' => ['manage_channels' => true, 'threads' => false],
            'meta' => [
                'status' => $this->clientsForLife->status?->value,
                'created_at' => $this->clientsForLife->created_at,
            ],
        ];
    }

    #[On('updateSidebar')]
    public function refreshClient(): void
    {
        $this->clientsForLife->refresh();
    }

    public function openEdit(): void
    {
        Gate::authorize('update', $this->clientsForLife);
        $c = $this->clientsForLife;
        $this->form = [
            'title' => $c->title,
            'description' => $c->description,
            'owner_user_id' => $c->owner_user_id,
        ];
        $this->resetValidation();
        $this->showEdit = true;
    }

    public function save(): void
    {
        Gate::authorize('update', $this->clientsForLife);

        $this->validate([
            'form.title' => 'required|string|max:255',
            'form.description' => 'nullable|string',
            'form.owner_user_id' => 'nullable|integer',
        ]);

        try {
            $this->clientsForLife = app(ClientsForLifeService::class)->update($this->clientsForLife, $this->form);
        } catch (ClientsForLifeException $e) {
            $this->addError('form.title', $e->getMessage());

            return;
        }

        $this->showEdit = false;
        $this->dispatch('updateSidebar');
    }

    public function openRelationship(?int $id = null): void
    {
        Gate::authorize('update', $this->clientsForLife);
        $this->editingRelationshipId = $id;
        $this->relationshipForm = ['internal_user_id' => null, 'customer_name' => '', 'customer_role' => '', 'responsible_user_id' => null, 'notes' => ''];
        if ($id) {
            $r = app(ClientsForLifeService::class)->findRelationship($this->clientsForLife, $id);
            $this->relationshipForm = [
                'internal_user_id' => $r->internal_user_id,
                'customer_name' => $r->customer_name,
                'customer_role' => $r->customer_role,
                'responsible_user_id' => $r->responsible_user_id,
                'notes' => $r->notes,
            ];
        }
        $this->resetValidation();
        $this->showRelationship = true;
    }

    public function saveRelationship(): void
    {
        Gate::authorize('update', $this->clientsForLife);

        $this->validate([
            'relationshipForm.internal_user_id' => 'required|integer',
            'relationshipForm.customer_name' => 'required|string|max:255',
            'relationshipForm.customer_role' => 'nullable|string|max:255',
            'relationshipForm.responsible_user_id' => 'nullable|integer',
            'relationshipForm.notes' => 'nullable|string',
        ]);

        $service = app(ClientsForLifeService::class);
        try {
            if ($this->editingRelationshipId) {
                $service->updateRelationship($service->findRelationship($this->clientsForLife, $this->editingRelationshipId), $this->relationshipForm);
            } else {
                $service->addRelationship($this->clientsForLife, $this->relationshipForm);
            }
        } catch (ClientsForLifeException $e) {
            $this->addError('relationshipForm.customer_name', $e->getMessage());

            return;
        }

        $this->showRelationship = false;
    }

    public function removeRelationship(int $id): void
    {
        Gate::authorize('update', $this->clientsForLife);

        $service = app(ClientsForLifeService::class);
        $service->removeRelationship($service->findRelationship($this->clientsForLife, $id));
    }

    public function openTouchpoint(?int $id = null): void
    {
        Gate::authorize('update', $this->clientsForLife);
        $this->editingTouchpointId = $id;
        $this->touchpointForm = ['type' => 'other', 'title' => '', 'scheduled_on' => now()->addWeek()->toDateString(), 'recurrence_months' => null, 'responsible_user_id' => null, 'notes' => ''];
        if ($id) {
            $t = app(ClientsForLifeService::class)->findTouchpoint($this->clientsForLife, $id);
            $this->touchpointForm = [
                'type' => $t->type,
                'title' => $t->title,
                'scheduled_on' => $t->scheduled_on?->toDateString(),
                'recurrence_months' => $t->recurrence_months,
                'responsible_user_id' => $t->responsible_user_id,
                'notes' => $t->notes,
            ];
        }
        $this->resetValidation();
        $this->showTouchpoint = true;
    }

    public function saveTouchpoint(): void
    {
        Gate::authorize('update', $this->clientsForLife);

        $this->validate([
            'touchpointForm.type' => 'required|string',
            'touchpointForm.title' => 'required|string|max:255',
            'touchpointForm.scheduled_on' => 'required|date',
            'touchpointForm.recurrence_months' => 'nullable|integer|min:1|max:120',
            'touchpointForm.responsible_user_id' => 'nullable|integer',
            'touchpointForm.notes' => 'nullable|string',
        ]);

        $service = app(ClientsForLifeService::class);
        try {
            if ($this->editingTouchpointId) {
                $service->updateTouchpoint($service->findTouchpoint($this->clientsForLife, $this->editingTouchpointId), $this->touchpointForm);
            } else {
                $service->addTouchpoint($this->clientsForLife, $this->touchpointForm);
            }
        } catch (ClientsForLifeException $e) {
            $this->addError('touchpointForm.title', $e->getMessage());

            return;
        }

        $this->showTouchpoint = false;
    }

    public function completeTouchpoint(int $id): void
    {
        Gate::authorize('update', $this->clientsForLife);

        $service = app(ClientsForLifeService::class);
        $service->completeTouchpoint($service->findTouchpoint($this->clientsForLife, $id));
    }

    public function removeTouchpoint(int $id): void
    {
        Gate::authorize('update', $this->clientsForLife);

        $service = app(ClientsForLifeService::class);
        $service->removeTouchpoint($service->findTouchpoint($this->clientsForLife, $id));
    }

    public function openHealthCheck(): void
    {
        Gate::authorize('update', $this->clientsForLife);
        $this->healthCheckForm = ['checked_on' => today()->toDateString(), 'goal' => '', 'observation' => '', 'obstacle' => '', 'local_solution' => '', 'system_support' => '', 'result' => 'ok'];
        $this->resetValidation();
        $this->showHealthCheck = true;
    }

    public function saveHealthCheck(): void
    {
        Gate::authorize('update', $this->clientsForLife);

        $this->validate([
            'healthCheckForm.checked_on' => 'required|date',
            'healthCheckForm.result' => 'required|string',
        ]);

        try {
            app(ClientsForLifeService::class)->addHealthCheck($this->clientsForLife, $this->healthCheckForm, auth()->user());
        } catch (ClientsForLifeException $e) {
            $this->addError('healthCheckForm.goal', $e->getMessage());

            return;
        }

        $this->showHealthCheck = false;
    }

    public function removeHealthCheck(int $id): void
    {
        Gate::authorize('update', $this->clientsForLife);

        $service = app(ClientsForLifeService::class);
        $service->removeHealthCheck($service->findHealthCheck($this->clientsForLife, $id));
    }

    public function activate(): void
    {
        Gate::authorize('update', $this->clientsForLife);

        try {
            $this->clientsForLife = app(ClientsForLifeService::class)->activate($this->clientsForLife);
        } catch (ClientsForLifeException $e) {
            session()->flash('error', $e->getMessage());

            return;
        }

        $this->dispatch('updateSidebar');
    }

    public function archive(): void
    {
        Gate::authorize('update', $this->clientsForLife);

        $this->clientsForLife = app(ClientsForLifeService::class)->archive($this->clientsForLife);
        $this->dispatch('updateSidebar');
    }

    public function deleteClient()
    {
        Gate::authorize('delete', $this->clientsForLife);

        app(ClientsForLifeService::class)->delete($this->clientsForLife);
        $this->dispatch('updateSidebar');

        return $this->redirect(route('clients-for-life.dashboard'), navigate: true);
    }

    protected function afterLinkChange(): void
    {
        $this->cancelLinking();
        $this->clientsForLife->refresh();
        $this->dispatch('updateSidebar');
    }

    public function render()
    {
        $client = $this->clientsForLife;

        $nodeIds = app(ClientsForLifeService::class)->nodeIds($client);
        $nodes = $nodeIds === [] ? collect() : OrganizationEntity::with('type:id,name')->whereIn('id', $nodeIds)->get();

        return view('clients-for-life::livewire.show', [
            'client' => $client->loadMissing(['owner:id,name', 'responsibleAgent:id,name', 'template:id,name']),
            'nodes' => $nodes,
            'relationships' => app(ClientsForLifeService::class)->listRelationships($client),
            'touchpoints' => ($touchpoints = app(ClientsForLifeService::class)->listTouchpoints($client)),
            'dueTouchpointCount' => $touchpoints->filter(fn ($t) => $t->isDue())->count(),
            'healthChecks' => app(ClientsForLifeService::class)->listHealthChecks($client),
            'teamUsers' => $client->team?->users()->orderBy('name')->get(['users.id', 'users.name']) ?? collect(),
            'linkCandidates' => $this->linkCandidates(),
        ])->layout('platform::layouts.app');
    }
}
