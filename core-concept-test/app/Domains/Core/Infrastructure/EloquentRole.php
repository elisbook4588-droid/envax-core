<?php

namespace App\Domains\Core\Infrastructure;

use App\Domains\Core\Domain\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Modelo Eloquent para la tabla `roles`.
 * Pertenece al dominio Core. Un rol pertenece a una organización.
 *
 * @see docs/architecture/DATA-MODEL.md
 *
 * @property int $id
 * @property int $organization_id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read EloquentOrganization $organization
 * @property-read Collection<int, User> $users
 */
class EloquentRole extends Model
{
    use SoftDeletes;

    protected $table = 'roles';

    protected $fillable = [
        'organization_id',
        'name',
        'slug',
        'description',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Convertir a entidad de dominio pura.
     */
    public function toDomain(): Role
    {
        return new Role(
            id: $this->id,
            organizationId: $this->organization_id,
            name: $this->name,
            slug: $this->slug,
            description: $this->description,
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
            'role_user',
            'role_id',
            'user_id',
        )->withTimestamps();
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(
            EloquentPermission::class,
            'permission_role',
            'role_id',
            'permission_id',
        )->withTimestamps();
    }
}
