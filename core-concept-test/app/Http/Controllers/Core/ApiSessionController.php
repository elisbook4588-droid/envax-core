<?php

namespace App\Http\Controllers\Core;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiSessionController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless($user, 401);

        return response()->json([
            'success' => true,
            'user' => [
                'id' => (int) $user->id,
                'name' => $user->name,
                'organization_id' => $user->organization_id === null ? null : (int) $user->organization_id,
                'site_id' => $user->current_site_id === null ? null : (int) $user->current_site_id,
            ],
        ]);
    }
}
