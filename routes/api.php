<?php

use App\Actions\SyncFieldDraft;
use App\Models\FieldDraft;
use App\Models\User;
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

// Field Offline Drafts Sync API (Step 3 — Sanctum Auth + Tenant Scoped)
Route::prefix('v1/field/drafts')
    ->middleware(['auth:sanctum', 'tenant.resolve'])
    ->group(function (): void {
        Route::get('/', function (Request $request): JsonResponse {
            /** @var User $user */
            $user = $request->user();

            $drafts = FieldDraft::query()
                ->where('user_id', $user->id)
                ->with('community:id,name')
                ->latest()
                ->get();

            return response()->json(['data' => $drafts]);
        })->name('api.v1.field.drafts.index');

        Route::post('/sync', function (Request $request, SyncFieldDraft $syncAction): JsonResponse {
            /** @var User $user */
            $user = $request->user();

            $validated = $request->validate([
                'drafts' => ['required', 'array', 'min:1'],
                'drafts.*.draft_key' => ['required', 'string', 'max:100'],
                'drafts.*.community_id' => ['nullable', 'integer'],
                'drafts.*.public_report_id' => ['nullable', 'integer'],
                'drafts.*.payload' => ['required', 'array'],
            ]);

            $synced = 0;
            $conflicts = [];

            foreach ($validated['drafts'] as $item) {
                $res = $syncAction->execute($user, $item);
                if ($res['conflict'] !== null) {
                    $conflicts[] = array_merge(
                        ['draft_key' => $res['draft']->draft_key, 'draft_id' => $res['draft']->id],
                        $res['conflict'],
                    );
                } else {
                    $synced++;
                }
            }

            return response()->json([
                'synced' => $synced,
                'conflicts' => $conflicts,
            ]);
        })->name('api.v1.field.drafts.sync');
    });
