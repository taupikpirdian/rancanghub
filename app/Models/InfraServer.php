<?php

namespace App\Models;

use App\Models\Concerns\GeneratesInventoryCode;
use Database\Factories\InfraServerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

#[Fillable([
    'code',
    'name',
    'type',
    'infra_source_id',
    'parent_id',
    'hostname',
    'ip_address',
    'management_ip',
    'location',
    'operating_system',
    'external_reference',
    'cpu_model',
    'cpu_cores',
    'ram_mb',
    'storage_gb',
    'status',
    'notes',
])]
class InfraServer extends Model
{
    /** @use HasFactory<InfraServerFactory> */
    use GeneratesInventoryCode, HasFactory;

    protected const CODE_PREFIX = 'SRV';

    public const TYPE_PHYSICAL = 'physical';

    public const TYPE_VM = 'vm';

    public const TYPE_LXC = 'lxc';

    public const TYPE_DOCKER = 'docker';

    public const TYPE_VPS = 'vps';

    public const TYPE_SHARED_HOSTING = 'shared_hosting';

    /**
     * @var array<int, string>
     */
    public const TYPES = [
        self::TYPE_PHYSICAL,
        self::TYPE_VM,
        self::TYPE_LXC,
        self::TYPE_DOCKER,
        self::TYPE_VPS,
        self::TYPE_SHARED_HOSTING,
    ];

    public const STATUS_PLANNED = 'planned';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public const STATUS_RETIRED = 'retired';

    /**
     * @var array<int, string>
     */
    public const STATUSES = [
        self::STATUS_PLANNED,
        self::STATUS_ACTIVE,
        self::STATUS_INACTIVE,
        self::STATUS_RETIRED,
    ];

    /**
     * @return BelongsTo<InfraSource, $this>
     */
    public function source(): BelongsTo
    {
        return $this->belongsTo(InfraSource::class, 'infra_source_id');
    }

    /**
     * @return BelongsTo<InfraServer, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<InfraServer, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * Summarize allocated resources from direct child instances.
     *
     * @return array{vcpu: float, ram_mb: int, storage_gb: float, cpu_overcommitted: bool, ram_overcommitted: bool}
     */
    public function allocationSummary(): array
    {
        $this->loadMissing('children');

        $vcpu = (float) $this->children->sum(fn (InfraServer $child): float => (float) ($child->cpu_cores ?? 0));
        $ramMb = (int) $this->children->sum(fn (InfraServer $child): int => (int) ($child->ram_mb ?? 0));
        $storageGb = (float) $this->children->sum(fn (InfraServer $child): float => (float) ($child->storage_gb ?? 0));

        return [
            'vcpu' => $vcpu,
            'ram_mb' => $ramMb,
            'storage_gb' => $storageGb,
            'cpu_overcommitted' => $this->cpu_cores !== null && $vcpu > (float) $this->cpu_cores,
            'ram_overcommitted' => $this->ram_mb !== null && $ramMb > $this->ram_mb,
        ];
    }

    public function save(array $options = []): bool
    {
        return DB::transaction(function () use ($options): bool {
            $servers = self::query()->orderBy('id')->lockForUpdate()->get(['id', 'parent_id'])->keyBy('id');
            $visited = [];
            $parentId = $this->parent_id;

            while ($parentId !== null) {
                if (($this->id !== null && (int) $parentId === (int) $this->id) || isset($visited[$parentId])) {
                    throw ValidationException::withMessages([
                        'parent_id' => 'Parent server tidak boleh membentuk relasi melingkar.',
                    ]);
                }

                $visited[$parentId] = true;
                $parent = $servers->get($parentId);

                if ($parent === null) {
                    throw ValidationException::withMessages([
                        'parent_id' => 'Parent server tidak ditemukan.',
                    ]);
                }

                $parentId = $parent->parent_id;
            }

            if (blank($this->code)) {
                $this->code = static::generateCode();
            }

            return parent::save($options);
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cpu_cores' => 'decimal:2',
            'ram_mb' => 'integer',
            'storage_gb' => 'decimal:2',
        ];
    }
}
