<?php

namespace Platform\ClientsForLife\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Symfony\Component\Uid\UuidV7;

/**
 * @ai.description Beziehung im Beziehungsnetz einer Clients-for-Life-Instanz: Person bei uns (internal_user) ↔ Person beim Kunden (Name/Rolle, optional CRM-Kontakt), mit Verantwortlichem für die Beziehung.
 *
 * @property-read string $uuid
 */
class ClientsForLifeRelationship extends Model
{
    use SoftDeletes;

    protected $table = 'clients_for_life_relationships';

    protected $fillable = [
        'uuid',
        'clients_for_life_id',
        'internal_user_id',
        'customer_name',
        'customer_role',
        'customer_contact_id',
        'responsible_user_id',
        'notes',
    ];

    protected $casts = ['uuid' => 'string'];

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

    public function internalUser(): BelongsTo
    {
        return $this->belongsTo(\Platform\Core\Models\User::class, 'internal_user_id');
    }

    public function responsible(): BelongsTo
    {
        return $this->belongsTo(\Platform\Core\Models\User::class, 'responsible_user_id');
    }
}
