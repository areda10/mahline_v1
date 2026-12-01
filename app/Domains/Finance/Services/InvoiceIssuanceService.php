<?php

declare(strict_types=1);

namespace App\Domains\Finance\Services;

use App\Domains\Finance\Models\Invoice;
use App\Domains\Finance\Models\InvoiceLine;
use Illuminate\Support\Facades\DB;

final class InvoiceIssuanceService
{
    /** @param array<string, mixed> $snapshot */
    public function issue(array $snapshot): Invoice
    {
        return DB::transaction(function () use ($snapshot): Invoice {
            $existing = Invoice::query()->where('cooperative_order_id', $snapshot['cooperative_order_id'])->first();
            if ($existing !== null) {
                return $existing;
            }

            $year = (int) now()->format('Y');
            $sequence = DB::table('finance_invoice_sequences')
                ->where('cooperative_id', $snapshot['cooperative_id'])
                ->where('sequence_year', $year)
                ->lockForUpdate()
                ->first();

            if ($sequence === null) {
                DB::table('finance_invoice_sequences')->insert([
                    'id' => (string) \Illuminate\Support\Str::ulid(),
                    'cooperative_id' => $snapshot['cooperative_id'],
                    'sequence_year' => $year,
                    'last_number' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $sequence = DB::table('finance_invoice_sequences')
                    ->where('cooperative_id', $snapshot['cooperative_id'])
                    ->where('sequence_year', $year)
                    ->lockForUpdate()
                    ->first();
            }

            $next = (int) $sequence->last_number + 1;
            DB::table('finance_invoice_sequences')->where('id', $sequence->id)->update([
                'last_number' => $next,
                'updated_at' => now(),
            ]);

            $invoice = Invoice::query()->create([
                'order_id' => $snapshot['order_id'],
                'cooperative_order_id' => $snapshot['cooperative_order_id'],
                'cooperative_id' => $snapshot['cooperative_id'],
                'customer_id' => $snapshot['customer_id'],
                'number' => sprintf('FAC-%04d-%06d', $year, $next),
                'currency' => $snapshot['currency'] ?? 'MAD',
                'status' => 'issued',
                'items_subtotal' => $snapshot['items_subtotal'],
                'delivery_fee' => $snapshot['delivery_fee'],
                'grand_total' => $snapshot['grand_total'],
                'snapshot' => $snapshot,
                'issued_at' => now(),
            ]);

            foreach ($snapshot['items'] as $item) {
                InvoiceLine::query()->create([
                    'invoice_id' => $invoice->getKey(),
                    'snapshot' => $item,
                    'quantity' => $item['quantity'],
                    'unit' => $item['unit'],
                    'unit_price' => $item['unit_price'],
                    'line_total' => $item['line_total'],
                ]);
            }

            return $invoice->load('lines');
        }, 3);
    }
}