<?php

namespace App\Domains\Core\Infrastructure;

use App\Domains\Core\Domain\Site;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Modelo Eloquent para la tabla `sites`.
 * Pertenece al dominio Core. Una sede pertenece a una organización.
 *
 * @see docs/architecture/DATA-MODEL.md
 *
 * @property int $id
 * @property int $organization_id
 * @property string $name
 * @property string $slug
 * @property string|null $address
 * @property string $timezone
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read EloquentOrganization $organization
 */
class EloquentSite extends Model
{
    use SoftDeletes;

    protected $table = 'sites';

    protected $fillable = [
        'organization_id',
        'name',
        'slug',
        'address',
        'timezone',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Convertir a entidad de dominio pura.
     */
    public function toDomain(): Site
    {
        return new Site(
            id: $this->id,
            organizationId: $this->organization_id,
            name: $this->name,
            slug: $this->slug,
            address: $this->address,
            timezone: $this->timezone,
            isActive: $this->is_active,
            createdAt: $this->created_at,
            updatedAt: $this->updated_at,
            deletedAt: $this->deleted_at,
        );
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(EloquentOrganization::class, 'organization_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'site_user',
            'site_id',
            'user_id',
        )->withPivot(['is_default'])->withTimestamps();
    }
}
