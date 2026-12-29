<?php

namespace App\Http\Controllers\Cash\Concerns;

use App\Domains\Core\Infrastructure\EloquentSite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

trait AuthorizesCashContext
{
    protected function rejectClientContext(Request $request): void
    {
        abort_if($request->hasAny(['organization_id', 'site_id', 'user_id', 'operator_id']), 422, 'El contexto y el operador se derivan del usuario autenticado.');
    }

    /** @return array{organization_id:int,site_id:int,user_id:int} */
    protected function cashContext(Request $request): array
    {
        $user = $request->user();
        $organizationId = (int) ($user?->organization_id ?? 0);
        $siteId = (int) ($user?->current_site_id ?? 0);
        $authorized = $user !== null && $organizationId > 0 && $siteId > 0
            && DB::table('organization_user')->where('organization_id', $organizationId)->where('user_id', $user->id)->exists()
            && DB::table('site_user')->where('site_id', $siteId)->where('user_id', $user->id)->exists()
            && EloquentSite::query()->whereKey($siteId)->where('organization_id', $organizationId)->where('is_active', true)->exists();
        abort_unless($authorized, 403);
        return ['organization_id' => $organizationId, 'site_id' => $siteId, 'user_id' => (int) $user->id];
    }

    protected function requireCashPermission(Request $request, string $permission): void
    {
        abort_unless($request->user()?->hasPermission($permission), 403);
    }
}
