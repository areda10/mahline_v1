<?php

declare(strict_types=1);

namespace App\Domains\Inventory\Http\Controllers;

use App\Domains\Inventory\Contracts\InventoryCountManager;
use App\Domains\Inventory\Exceptions\InventoryReservationConflict;
use App\Domains\Inventory\Services\Counts\InventoryCountQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

final class InventoryCountController
{
    public function index(Request $request, string $cooperativeId, InventoryCountQueryService $counts): JsonResponse
    {
        return response()->json([
            'data' => $counts->sessionsForCooperative(
                $cooperativeId,
                (string) $request->user()->getKey(),
            ),
        ]);
    }

    public function show(Request $request, string $sessionId, InventoryCountQueryService $counts): JsonResponse
    {
        return response()->json([
            'data' => $counts->show($sessionId, (string) $request->user()->getKey()),
        ]);
    }

    public function create(Request $request, string $cooperativeId, InventoryCountManager $counts): JsonResponse
    {
        $data = $request->validate([
            'inventory_type' => ['required', 'string', 'in:full,partial'],
            'stock_ids' => ['exclude_unless:inventory_type,partial', 'required', 'array', 'min:1'],
            'stock_ids.*' => ['required', 'ulid', 'distinct'],
            'idempotency_key' => ['required', 'string', 'max:100'],
        ]);

        try {
            $sessionId = $counts->createSession(
                $cooperativeId,
                $data['stock_ids'] ?? [],
                (string) $request->user()->getKey(),
                $this->idempotencyKey($request, $data['idempotency_key']),
                $data['inventory_type'],
            );
        } catch (InventoryReservationConflict $exception) {
            Log::notice('Physical inventory session creation blocked by a stock lock.', [
                'cooperative_id' => $cooperativeId,
                'actor_id' => (string) $request->user()->getKey(),
                'inventory_type' => $data['inventory_type'],
                'exception' => $exception,
            ]);

            return response()->json([
                'message' => __('operations.inventory_stock_conflict'),
            ], 409);
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'message' => __('operations.count_no_stock_to_inventory'),
            ], 422);
        }

        return response()->json(['session_id' => $sessionId], 201);
    }

    public function record(Request $request, string $sessionId, string $itemId, InventoryCountManager $counts): JsonResponse
    {
        $data = $request->validate([
            'counted_quantity' => ['required', 'string', 'regex:/^\d{1,12}$/'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $counts->recordCount(
                $itemId,
                $data['counted_quantity'],
                $data['reason'] ?? null,
                (string) $request->user()->getKey(),
                $sessionId,
            );
        } catch (InventoryReservationConflict $exception) {
            return $this->conflictResponse($exception);
        } catch (InvalidArgumentException $exception) {
            return $this->invalidOperationResponse($exception);
        }

        return response()->json(['status' => 'counted']);
    }

    public function validateSession(Request $request, string $sessionId, InventoryCountManager $counts): JsonResponse
    {
        try {
            $counts->validateSession($sessionId, (string) $request->user()->getKey());
        } catch (InventoryReservationConflict $exception) {
            return $this->conflictResponse($exception);
        } catch (InvalidArgumentException $exception) {
            return $this->invalidOperationResponse($exception);
        }

        return response()->json(['status' => 'validated_or_partially_validated']);
    }

    public function cancel(Request $request, string $sessionId, InventoryCountManager $counts): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        try {
            $counts->cancelSession($sessionId, $data['reason'], (string) $request->user()->getKey());
        } catch (InventoryReservationConflict $exception) {
            return $this->conflictResponse($exception);
        } catch (InvalidArgumentException $exception) {
            return $this->invalidOperationResponse($exception);
        }

        return response()->json(['status' => 'cancelled']);
    }

    private function idempotencyKey(Request $request, string $validatedKey): string
    {
        $header = trim((string) $request->header('Idempotency-Key'));

        return $header !== '' ? $header : $validatedKey;
    }

    private function conflictResponse(InventoryReservationConflict $exception): JsonResponse
    {
        report($exception);

        return response()->json(['message' => __('operations.inventory_stock_conflict')], 409);
    }

    private function invalidOperationResponse(InvalidArgumentException $exception): JsonResponse
    {
        report($exception);

        return response()->json(['message' => __('operations.inventory_operation_invalid')], 422);
    }
}
