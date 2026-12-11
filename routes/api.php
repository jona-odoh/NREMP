<?php

use App\Services\GeographyLookupService;
use App\Services\SmsReportingService;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Public Cascading Geography API (Tenant-scoped, Cached)
Route::prefix('geography')
    ->middleware(['tenant.resolve'])
    ->group(function (): void {
        Route::get('/states', function (GeographyLookupService $lookup, TenantContext $tenantContext): JsonResponse {
            return response()->json([
                'data' => $lookup->getStates($tenantContext->get()),
            ]);
        })->name('api.geography.states');

        Route::get('/lgas', function (Request $request, GeographyLookupService $lookup, TenantContext $tenantContext): JsonResponse {
            $stateId = (int) $request->query('state_id', '0');
            if ($stateId <= 0) {
                return response()->json(['data' => []]);
            }

            return response()->json([
                'data' => $lookup->getLgasByState($stateId, $tenantContext->get()),
            ]);
        })->name('api.geography.lgas');

        Route::get('/wards', function (Request $request, GeographyLookupService $lookup, TenantContext $tenantContext): JsonResponse {
            $lgaId = (int) $request->query('lga_id', '0');
            if ($lgaId <= 0) {
                return response()->json(['data' => []]);
            }

            return response()->json([
                'data' => $lookup->getWardsByLga($lgaId, $tenantContext->get()),
            ]);
        })->name('api.geography.wards');

        Route::get('/communities', function (Request $request, GeographyLookupService $lookup, TenantContext $tenantContext): JsonResponse {
            $wardId = (int) $request->query('ward_id', '0');
            if ($wardId <= 0) {
                return response()->json(['data' => []]);
            }

            return response()->json([
                'data' => $lookup->getCommunitiesByWard($wardId, $tenantContext->get()),
            ]);
        })->name('api.geography.communities');
    });

// Inbound SMS Reporting Webhook Stub (Step 2)
Route::post('/v1/sms/inbound', function (Request $request, SmsReportingService $smsService): JsonResponse {
    $expectedToken = (string) config('services.sms.webhook_token', '');
    $providedToken = (string) ($request->header('X-SMS-Token') ?? $request->bearerToken() ?? '');

    $authenticatedViaSanctum = auth('sanctum')->check();
    $tokenValid = $expectedToken !== '' && hash_equals($expectedToken, $providedToken);

    if (! $authenticatedViaSanctum && ! $tokenValid) {
        return response()->json([
            'success' => false,
            'tracking_code' => null,
            'message' => 'Unauthorized SMS webhook token.',
        ], 401);
    }

    $validated = $request->validate([
        'from' => ['required', 'string', 'max:40'],
        'message' => ['required', 'string', 'max:1000'],
    ]);

    $result = $smsService->parseSmsReport($validated['message'], $validated['from']);

    return response()->json($result, $result['success'] ? 201 : 422);
})->name('api.v1.sms.inbound');
