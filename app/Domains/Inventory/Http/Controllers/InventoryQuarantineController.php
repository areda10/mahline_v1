<?php

declare(strict_types=1);

namespace App\Domains\Inventory\Http\Controllers;

use App\Domains\Inventory\Contracts\InventoryQuarantineManager;
use App\Domains\Inventory\Enums\InventoryInspectionResult;
use App\Domains\Inventory\Enums\InventoryStockableType;
use App\Domains\Inventory\Exceptions\InventoryReservationConflict;
use App\Domains\Inventory\Services\Quarantine\InventoryQuarantineQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

final class InventoryQuarantineController
{
    public function index(Request $request, string $cooperativeId, InventoryQuarantineQueryService $quarantines): JsonResponse
    {
        return response()->json([
            'data' => $quarantines->index(
                $cooperativeId,
                (string) $request->user()->getKey(),
            ),
        ]);
    }

    public function receive(Request $request, string $cooperativeId, InventoryQuarantineManager $quarantines): JsonResponse
    {
        $data = $request->validate([
            'stockable_type' => ['required', 'in:product,variant'],
            'stockable_id' => ['required', 'ulid'],
            'quantity' => ['required', 'string', 'regex:/^\d{1,12}$/'],
            'source_type' => ['required', 'string', 'max:60'],
            'source_id' => ['required', 'ulid'],
            'reason' => ['required', 'string', 'max:500'],
            'idempotency_key' => ['required', 'string', 'max:100'],
        ]);

        return $this->execute(function () use ($request, $cooperativeId, $quarantines, $data): array {
            $quarantineId = $quarantines->receiveReturn(
                $cooperativeId,
                InventoryStockableType::from($data['stockable_type']),
                $data['stockable_id'],
                $data['quantity'],
                $data['source_type'],
                $data['source_id'],
                $data['reason'],
                (string) $request->user()->getKey(),
                $this->idempotencyKey($request, $data['idempotency_key']),
            );

            return ['quarantine_id' => $quarantineId];
        }, 201);
    }

    public function inspect(Request $request, string $quarantineId, InventoryQuarantineManager $quarantines): JsonResponse
    {
        $data = $request->validate([
            'result' => ['required', 'in:compliant,non_compliant'],
            'reason' => ['required', 'string', 'max:500'],
            'idempotency_key' => ['required', 'string', 'max:100'],
        ]);

        return $this->execute(function () use ($request, $quarantines, $quarantineId, $data): array {
            $quarantines->inspect(
                $quarantineId,
                InventoryInspectionResult::from($data['result']),
                $data['reason'],
                (string) $request->user()->getKey(),
                $this->idempotencyKey($request, $data['idempotency_key']),
            );

            return ['status' => 'inspected'];
        });
    }

    public function authorizeSale(Request $request, string $quarantineId, InventoryQuarantineManager $quarantines): JsonResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'string', 'regex:/^\d{1,12}$/'],
            'reason' => ['required', 'string', 'max:500'],
            'idempotency_key' => ['required', 'string', 'max:100'],
        ]);

        return $this->execute(function () use ($request, $quarantines, $quarantineId, $data): array {
            $authorizationId = $quarantines->authorizeSale(
                $quarantineId,
                $data['quantity'],
                $data['reason'],
                (string) $request->user()->getKey(),
                $this->idempotencyKey($request, $data['idempotency_key']),
            );

            return ['authorization_id' => $authorizationId];
        }, 201);
    }

    public function revokeSale(Request $request, string $authorizationId, InventoryQuarantineManager $quarantines): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
            'idempotency_key' => ['required', 'string', 'max:100'],
        ]);

        return $this->execute(function () use ($request, $quarantines, $authorizationId, $data): array {
            $quarantines->revokeSale(
                $authorizationId,
                $data['reason'],
                (string) $request->user()->getKey(),
                $this->idempotencyKey($request, $data['idempotency_key']),
            );

            return ['status' => 'revoked'];
        });
    }

    private function idempotencyKey(Request $request, string $validatedKey): string
    {
        $header = trim((string) $request->header('Idempotency-Key'));

        return $header !== '' ? $header : $validatedKey;
    }

    private function execute(callable $operation, int $status = 200): JsonResponse
    {
        try {
            return response()->json($operation(), $status);
        } catch (InventoryReservationConflict $exception) {
            report($exception);

            return response()->json(['message' => __('operations.inventory_stock_conflict')], 409);
        } catch (InvalidArgumentException $exception) {
            report($exception);

            return response()->json(['message' => __('operations.inventory_operation_invalid')], 422);
        }
    }
}
