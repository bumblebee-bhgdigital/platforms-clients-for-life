<?php

namespace Platform\ClientsForLife\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Symfony\Component\Uid\UuidV7;

/**
 * @ai.description Gesundheitscheck einer Clients-for-Life-Instanz: Antworten auf die vier Fragen (Ziel, Beobachtung, Hindernis, Lösung: selbst bzw. mit Gesamtsystem) mit Ergebnis ok/attention. Die Checks bilden den Verlauf der Beziehung; attention erzeugt eine Maßnahme (Planner-Aufgabe).
 *
 * @property-read string $uuid
 */
class ClientsForLifeHealthCheck extends Model
{
    use SoftDeletes;

    public const RESULTS = [
        'ok' => 'In Ordnung',
        'attention' => 'Auffällig',
    ];

    /** Die vier Fragen (4 = 4a + 4b), Schlüssel wie im Lenkungsausschuss-Leitfaden des Management Books. */
    public const QUESTIONS = [
        'goal' => 'Was wollten wir mit dem Kunden erreichen?',
        'observation' => 'Was beobachten wir tatsächlich?',
        'obstacle' => 'Was hindert uns momentan?',
        'local_solution' => 'Was können wir selbst lösen?',
        'system_support' => 'Wobei brauchen wir das Gesamtsystem?',
    ];

    protected $table = 'clients_for_life_health_checks';

    protected $fillable = [
        'uuid',
        'clients_for_life_id',
        'checked_on',
        'goal',
        'observation',
        'obstacle',
        'local_solution',
        'system_support',
        'result',
        'measure_task_id',
        'checked_by_user_id',
    ];

    protected $casts = [
        'uuid' => 'string',
        'checked_on' => 'date',
        'measure_task_id' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->uuid)) {
                do {
                    $uuid = UuidV7::generate();
                } while (self::withTrashed()->where('uuid', $uuid)->exists());
                $model->uuid = $uuid;
            }
        });
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(ClientsForLife::class, 'clients_for_life_id');
    }

    public function checkedBy(): BelongsTo
    {
        return $this->belongsTo(\Platform\Core\Models\User::class, 'checked_by_user_id');
    }

    public function needsAttention(): bool
    {
        return $this->result === 'attention';
    }
}
