<?php

namespace App\Models;

use App\Models\Concerns\GeneratesInventoryCode;
use Database\Factories\ServiceCatalogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'code',
    'service_category_id',
    'name',
    'description',
    'billing_type',
    'billing_cycle',
    'billing_unit',
    'default_price',
    'currency',
    'status',
    'notes',
    'maintenance_items',
])]
class ServiceCatalog extends Model
{
    /** @use HasFactory<ServiceCatalogFactory> */
    use GeneratesInventoryCode, HasFactory, SoftDeletes;

    protected const CODE_PREFIX = 'SVC';

    public const BILLING_TYPE_RECURRING = 'recurring';

    public const BILLING_TYPE_ONE_TIME = 'one_time';

    /**
     * @var array<int, string>
     */
    public const BILLING_TYPES = [
        self::BILLING_TYPE_RECURRING,
        self::BILLING_TYPE_ONE_TIME,
    ];

    public const BILLING_CYCLE_MONTHLY = 'monthly';

    public const BILLING_CYCLE_QUARTERLY = 'quarterly';

    public const BILLING_CYCLE_SEMI_ANNUALLY = 'semi_annually';

    public const BILLING_CYCLE_YEARLY = 'yearly';

    /**
     * @var array<int, string>
     */
    public const BILLING_CYCLES = [
        self::BILLING_CYCLE_MONTHLY,
        self::BILLING_CYCLE_QUARTERLY,
        self::BILLING_CYCLE_SEMI_ANNUALLY,
        self::BILLING_CYCLE_YEARLY,
    ];

    /**
     * @var array<int, string>
     */
    public const DEFAULT_BILLING_UNITS = [
        'Server',
        'Instance',
        'Database',
        'Application',
        'Package',
        'GB',
        'TB',
        'Domain',
        'Certificate',
        'Hour',
        'Project',
        'License',
        'Service',
    ];

    public const DEFAULT_CURRENCY = 'IDR';

    /**
     * @var array<int, string>
     */
    public const SUPPORTED_CURRENCIES = [
        'IDR',
        'USD',
        'SGD',
        'EUR',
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
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'default_price' => 'decimal:2',
            'maintenance_items' => 'array',
        ];
    }

    /**
     * @return BelongsTo<ServiceCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    /**
     * Ensure service codes stay immutable and billing cycles remain consistent with billing type.
     *
     * @param  array<string, mixed>  $options
     */
    public function save(array $options = []): bool
    {
        if (! $this->exists && blank($this->code)) {
            $this->code = static::generateCode();
        }

        if ($this->exists && $this->isDirty('code')) {
            $this->code = $this->getOriginal('code');
        }

        if ($this->billing_type === self::BILLING_TYPE_ONE_TIME) {
            $this->billing_cycle = null;
        }

        return parent::save($options);
    }
}
