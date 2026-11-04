<?php

namespace App\Domains\Core\Infrastructure;

use App\Domains\Core\Domain\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Modelo Eloquent para la tabla `organizations`.
 * Pertenece al dominio Core. Es el aislador principal de multiempresa.
 *
 * @see docs/architecture/DATA-MODEL.md
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $legal_name
 * @property string|null $tax_id
 * @property string $currency
 * @property string $timezone
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, EloquentSite> $sites
 * @property-read Collection<int, User> $users
 */
class EloquentOrganization extends Model
{
    use SoftDeletes;

    protected $table = 'organizations';

    protected $fillable = [
        'name',
        'slug',
        'legal_name',
        'tax_id',
        'currency',
        'timezone',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Convertir a entidad de dominio pura.
     */
    public function toDomain(): Organization
    {
        return new Organization(
            id: $this->id,
            name: $this->name,
            slug: $this->slug,
            legalName: $this->legal_name,
            taxId: $this->tax_id,
            currency: $this->currency,
            timezone: $this->timezone,
            createdAt: $this->created_at,
            updatedAt: $this->updated_at,
            deletedAt: $this->deleted_at,
        );
    }

    public function sites(): HasMany
    {
        return $this->hasMany(EloquentSite::class, 'organization_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'organization_user',
            'organization_id',
            'user_id',
        )->withPivot(['is_owner'])->withTimestamps();
    }
}
