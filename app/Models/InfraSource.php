<?php

namespace App\Models;

use Database\Factories\InfraSourceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'type', 'website', 'notes', 'status'])]
class InfraSource extends Model
{
    /** @use HasFactory<InfraSourceFactory> */
    use HasFactory;

    public const TYPE_INTERNAL = 'internal';

    public const TYPE_EXTERNAL = 'external';

    /**
     * @var array<int, string>
     */
    public const TYPES = [
        self::TYPE_INTERNAL,
        self::TYPE_EXTERNAL,
    ];

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    /**
     * @var array<int, string>
     */
    public const STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_INACTIVE,
    ];

    /**
     * @return HasMany<InfraServer, $this>
     */
    public function servers(): HasMany
    {
        return $this->hasMany(InfraServer::class, 'infra_source_id');
    }
}
