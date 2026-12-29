<?php

namespace App\Http\Controllers\Crm;

use App\Domains\Core\Infrastructure\EloquentSite;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    public function show(Request $request, string $customerNumber): JsonResponse
    {
        $user = $request->user();
        $organizationId = (int) ($user?->organization_id ?? 0);
        $siteId = (int) ($user?->current_site_id ?? 0);
        abort_unless($user && $organizationId > 0 && $siteId > 0
            && DB::table('organization_user')->where('organization_id', $organizationId)->where('user_id', $user->id)->exists()
            && DB::table('site_user')->where('site_id', $siteId)->where('user_id', $user->id)->exists()
            && EloquentSite::query()->whereKey($siteId)->where('organization_id', $organizationId)->where('is_active', true)->exists(), 403);

        $customer = DB::table('customers')->where('organization_id', $organizationId)->where('customer_number', $customerNumber)->where('is_active', true)->whereNull('deleted_at')->first();
        abort_unless($customer, 404);
        return response()->json(['success' => true, 'customer' => [
            'id' => (int) $customer->id, 'customer_number' => $customer->customer_number, 'name' => $customer->name,
            'email' => $customer->email, 'phone' => $customer->phone,
        ]]);
    }
}
