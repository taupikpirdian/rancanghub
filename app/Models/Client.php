<?php

namespace App\Models;

use App\Models\Concerns\GeneratesInventoryCode;
use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'code',
    'name',
    'type',
    'pic_name',
    'phone',
    'email',
    'billing_email',
    'address',
    'tax_number',
    'status',
    'notes',
])]
class Client extends Model
{
    /** @use HasFactory<ClientFactory> */
    use GeneratesInventoryCode, HasFactory, SoftDeletes;

    protected const CODE_PREFIX = 'CLT';

    public const TYPE_INDIVIDUAL = 'individual';

    public const TYPE_COMPANY = 'company';

    /**
     * @var array<int, string>
     */
    public const TYPES = [
        self::TYPE_INDIVIDUAL,
        self::TYPE_COMPANY,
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
     * Ensure client codes are always generated on creation and remain immutable afterward.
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

        return parent::save($options);
    }
}
