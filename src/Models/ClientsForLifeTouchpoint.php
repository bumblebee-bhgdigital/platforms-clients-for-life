<?php

namespace Platform\ClientsForLife\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Symfony\Component\Uid\UuidV7;

/**
 * @ai.description Touchpoint einer Clients-for-Life-Instanz: geplanter oder erfolgter Kontaktpunkt mit dem Kunden (z. B. Jahresmeeting, Frühwarnbesuch) mit Termin, Art und Verantwortlichem. Mit recurrence_months wiederkehrend (Jahresmeeting = 12).
 *
 * @property-read string $uuid
 */
class ClientsForLifeTouchpoint extends Model
{
    use SoftDeletes;

    public const TYPES = [
        'annual_meeting' => 'Jahresmeeting',
        'early_warning_visit' => 'Frühwarnbesuch',
        'call' => 'Telefonat',
        'visit' => 'Besuch',
        'other' => 'Sonstiges',
    ];

    protected $table = 'clients_for_life_touchpoints';

    protected $fillable = [
        'uuid',
        'clients_for_life_id',
        'type',
        'title',
        'scheduled_on',
        'done_at',
        'recurrence_months',
        'responsible_user_id',
        'notes',
    ];

    protected $casts = [
        'uuid' => 'string',
        'scheduled_on' => 'date',
        'done_at' => 'datetime',
        'recurrence_months' => 'integer',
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

    public function responsible(): BelongsTo
    {
        return $this->belongsTo(\Platform\Core\Models\User::class, 'responsible_user_id');
    }

    public function isDone(): bool
    {
        return $this->done_at !== null;
    }

    /** Offen und Termin heute oder früher. */
    public function isDue(): bool
    {
        return ! $this->isDone() && $this->scheduled_on !== null && $this->scheduled_on->lte(today());
    }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereNull('done_at');
    }

    public function scopeDue(Builder $q): Builder
    {
        return $q->whereNull('done_at')->whereDate('scheduled_on', '<=', today());
    }
}
