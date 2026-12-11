<?php

declare(strict_types=1);

namespace App\Domains\Inventory\Http\Controllers;

use App\Domains\Inventory\Contracts\InventoryThresholdManager;
use App\Domains\Inventory\Exceptions\InventoryReservationConflict;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

final class InventoryThresholdController
{
    public function update(Request $request, string $stockId, InventoryThresholdManager $thresholds): JsonResponse
    {
        $data = $request->validate([
            'threshold' => ['required', 'string', 'regex:/^\d{1,12}$/'],
            'reason' => ['required', 'string', 'max:500'],
            'idempotency_key' => ['required', 'string', 'max:100'],
        ]);

        try {
            $thresholds->setLowStockThreshold(
                $stockId,
                $data['threshold'],
                $data['reason'],
                (string) $request->user()->getKey(),
                $this->idempotencyKey($request, $data['idempotency_key']),
            );
        } catch (InventoryReservationConflict $exception) {
            report($exception);

            return response()->json(['message' => __('operations.inventory_stock_conflict')], 409);
        } catch (InvalidArgumentException $exception) {
            report($exception);

            return response()->json(['message' => __('operations.inventory_operation_invalid')], 422);
        }

        return response()->json(['status' => 'updated']);
    }

    private function idempotencyKey(Request $request, string $validatedKey): string
    {
        $header = trim((string) $request->header('Idempotency-Key'));

        return $header !== '' ? $header : $validatedKey;
    }
}
