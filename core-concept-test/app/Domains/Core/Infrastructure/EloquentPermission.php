<?php

namespace App\Domains\Core\Infrastructure;

use App\Domains\Core\Domain\Permission;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Modelo Eloquent para la tabla `permissions`.
 * Pertenece al dominio Core. Un permiso es por operación (view/create/edit/delete/approve).
 *
 * @see docs/architecture/DATA-MODEL.md
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string $module
 * @property string $action
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, EloquentRole> $roles
 */
class EloquentPermission extends Model
{
    use SoftDeletes;

    protected $table = 'permissions';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'module',
        'action',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Convertir a entidad de dominio pura.
     */
    public function toDomain(): Permission
    {
        return new Permission(
            id: $this->id,
            name: $this->name,
            slug: $this->slug,
            description: $this->description,
            module: $this->module,
            action: $this->action,
            createdAt: $this->created_at,
            updatedAt: $this->updated_at,
            deletedAt: $this->deleted_at,
        );
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            EloquentRole::class,
            'permission_role',
            'permission_id',
            'role_id',
        )->withTimestamps();
    }
}
