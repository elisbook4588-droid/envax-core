<?php

namespace App\Http\Controllers\Core;

use App\Domains\Core\Infrastructure\EloquentOrganization;
use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;

/**
 * Controlador mínimo de organizaciones para probar autorización (Clase 4).
 * Solo expone `show` para verificar que el 403 se aplica en el servidor.
 */
class OrganizationController extends Controller
{
    use AuthorizesRequests;

    /**
     * Mostrar una organización. Requiere permiso `organizations.view`
     * y pertenencia del usuario a la organización (aislamiento).
     */
    public function show(EloquentOrganization $organization): JsonResponse
    {
        $this->authorize('view', $organization);

        return response()->json([
            'id' => $organization->id,
            'name' => $organization->name,
            'slug' => $organization->slug,
        ]);
    }
}
