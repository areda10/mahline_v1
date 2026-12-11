<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Inventory\Concurrency;

use App\Domains\Audit\Contracts\AuditWriter;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Inventory\Contracts\InventoryStockManager;
use App\Domains\Inventory\Enums\InventoryStockableType;
use App\Domains\Inventory\Models\InventoryIdempotencyRecord;
use App\Domains\Inventory\Models\InventoryMovement;
use App\Domains\Inventory\Models\InventoryOutboxMessage;
use App\Domains\Inventory\Models\InventoryStock;
use App\Domains\Products\Models\Product;
use App\Domains\Products\Models\ProductUnit;
use App\Shared\DTOs\AuditEntryDTO;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use Throwable;

final class InventoryStockConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // This test isolates concurrent stock writes; Audit has its own append-only
        // integration tests and must never be cleaned up with DELETE statements.
        $this->app->instance(AuditWriter::class, new class implements AuditWriter
        {
            public function record(AuditEntryDTO $entry): void {}

            public function verifyIntegrity(): bool
            {
                return true;
            }
        });

        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);
    }

    public function test_concurrent_receipts_adjustment_and_idempotent_replay_preserve_the_stock_ledger(): void
    {
        if (! function_exists('pcntl_fork') || DB::connection()->getDriverName() !== 'mysql') {
            self::markTestSkipped('This concurrency test requires pcntl and MySQL InnoDB row-level locking.');
        }

        $cooperative = Cooperative::factory()->active()->create();
        $admin = User::factory()->create([
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
            'cooperative_id' => $cooperative->getKey(),
        ]);
        $admin->roles()->attach(Role::query()->where('slug', 'cooperative_admin')->value('id'));

        $unit = ProductUnit::query()->firstOrCreate(
            ['code' => 'kg'],
            ['label' => 'Kilogramme', 'dimension' => 'weight', 'sort_order' => 10, 'is_active' => true],
        );
        $product = Product::factory()->forCooperative($cooperative)->create([
            'unit_id' => $unit->getKey(),
        ]);

        $manager = app(InventoryStockManager::class);
        $cooperativeId = (string) $cooperative->getKey();
        $productId = (string) $product->getKey();
        $actorId = (string) $admin->getKey();
        $stockId = $manager->initialize(
            $cooperativeId,
            InventoryStockableType::PRODUCT,
            $productId,
            'u',
            '5',
            'Solde initial du test de concurrence.',
            $actorId,
            'parallel-inventory-initialize',
        );

        // Workers use independent connections and must see committed fixtures.
        DB::connection()->commit();

        $directory = sys_get_temp_dir().'/mahline-inventory-'.bin2hex(random_bytes(8));
        if (! mkdir($directory, 0700) && ! is_dir($directory)) {
            self::fail('Unable to create the inventory concurrency test directory.');
        }

        $readyFiles = [$directory.'/worker-1.ready', $directory.'/worker-2.ready'];
        $resultFiles = [$directory.'/worker-1.result', $directory.'/worker-2.result'];
        $children = [];

        try {
            $this->runConcurrentPair(
                $stockId,
                $cooperativeId,
                $productId,
                $actorId,
                [
                    ['operation' => 'receive', 'quantity' => '3', 'reason' => 'Réception simultanée A.', 'key' => 'parallel-receipt-a'],
                    ['operation' => 'receive', 'quantity' => '3', 'reason' => 'Réception simultanée B.', 'key' => 'parallel-receipt-b'],
                ],
                $directory,
                $readyFiles,
                $resultFiles,
                $children,
            );

            self::assertSame('11.000', InventoryStock::query()->findOrFail($stockId)->quantity_on_hand);
            self::assertSame(3, InventoryMovement::query()->where('stock_id', $stockId)->count());

            $this->runConcurrentPair(
                $stockId,
                $cooperativeId,
                $productId,
                $actorId,
                [
                    ['operation' => 'receive', 'quantity' => '3', 'reason' => 'Réception répétée.', 'key' => 'parallel-same-idempotency-key'],
                    ['operation' => 'receive', 'quantity' => '3', 'reason' => 'Réception répétée.', 'key' => 'parallel-same-idempotency-key'],
                ],
                $directory,
                $readyFiles,
                $resultFiles,
                $children,
            );

            self::assertSame('14.000', InventoryStock::query()->findOrFail($stockId)->quantity_on_hand);
            self::assertSame(4, InventoryMovement::query()->where('stock_id', $stockId)->count());
            self::assertSame(1, InventoryIdempotencyRecord::query()
                ->where('subject_type', 'inventory_stock')
                ->where('subject_id', $stockId)
                ->where('operation', 'receive')
                ->where('idempotency_key', 'parallel-same-idempotency-key')
                ->count());

            $this->runConcurrentPair(
                $stockId,
                $cooperativeId,
                $productId,
                $actorId,
                [
                    ['operation' => 'receive', 'quantity' => '3', 'reason' => 'Réception concurrente.', 'key' => 'parallel-receipt-adjustment'],
                    ['operation' => 'adjust', 'quantity' => '-2', 'reason' => 'Correction concurrente.', 'key' => 'parallel-adjustment'],
                ],
                $directory,
                $readyFiles,
                $resultFiles,
                $children,
            );

            self::assertSame('15.000', InventoryStock::query()->findOrFail($stockId)->quantity_on_hand);
            self::assertSame(6, InventoryMovement::query()->where('stock_id', $stockId)->count());
            self::assertSame(['u'], InventoryMovement::query()
                ->where('stock_id', $stockId)
                ->pluck('unit_code')
                ->unique()
                ->all());
        } finally {
            foreach ($children as $pid) {
                pcntl_waitpid($pid, $status);
            }

            if (DB::connection()->transactionLevel() > 0) {
                DB::connection()->rollBack();
            }

            InventoryOutboxMessage::query()
                ->where('event_key', 'inventory.stock.changed')
                ->where('payload->stock_id', $stockId)
                ->delete();
            InventoryIdempotencyRecord::query()
                ->where('subject_type', 'inventory_stock')
                ->where('subject_id', $stockId)
                ->delete();
            InventoryMovement::query()->where('stock_id', $stockId)->delete();
            InventoryStock::query()->whereKey($stockId)->delete();

            foreach (['audit_logs', 'audit_entries'] as $table) {
                if (Schema::hasTable($table)) {
                    $query = DB::table($table);
                    if (Schema::hasColumn($table, 'subject_id')) {
                        $query->where('subject_id', $stockId)->delete();
                    }
                }
            }

            DB::table('products')->where('id', $productId)->delete();
            DB::table('user_role')->where('user_id', $actorId)->delete();
            DB::table('users')->where('id', $actorId)->delete();
            DB::table('addresses')->where('cooperative_id', $cooperativeId)->delete();
            DB::table('cooperatives')->where('id', $cooperativeId)->delete();

            // RefreshDatabase expects an open transaction for its teardown.
            if (DB::connection()->transactionLevel() === 0) {
                DB::connection()->beginTransaction();
            }

            foreach (array_merge($readyFiles, $resultFiles) as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
            if (is_dir($directory)) {
                rmdir($directory);
            }
        }
    }

    /**
     * Start two independent workers while the parent holds the stock row lock.
     *
     * @param  array<int, array{operation: string, quantity: string, reason: string, key: string}>  $operations
     * @param  array<int, string>  $readyFiles
     * @param  array<int, string>  $resultFiles
     * @param  array<int, int>  $children
     */
    private function runConcurrentPair(
        string $stockId,
        string $cooperativeId,
        string $productId,
        string $actorId,
        array $operations,
        string $directory,
        array $readyFiles,
        array $resultFiles,
        array &$children,
    ): void {
        foreach (array_merge($readyFiles, $resultFiles) as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }

        DB::connection()->beginTransaction();
        InventoryStock::query()->whereKey($stockId)->lockForUpdate()->firstOrFail();

        foreach ([0, 1] as $index) {
            $pid = pcntl_fork();
            if ($pid === -1) {
                self::fail('Unable to fork an inventory worker.');
            }

            if ($pid === 0) {
                try {
                    config([
                        'database.connections.inventory_worker' => config('database.connections.mysql'),
                    ]);
                    DB::setDefaultConnection('inventory_worker');
                    DB::purge('inventory_worker');
                    DB::reconnect('inventory_worker');

                    file_put_contents($readyFiles[$index], 'ready');
                    $operation = $operations[$index];
                    $worker = app(InventoryStockManager::class);

                    if ($operation['operation'] === 'receive') {
                        $result = $worker->receive(
                            $cooperativeId,
                            InventoryStockableType::PRODUCT,
                            $productId,
                            $operation['quantity'],
                            $operation['reason'],
                            $actorId,
                            $operation['key'],
                        );
                    } else {
                        $result = $worker->adjust(
                            $cooperativeId,
                            InventoryStockableType::PRODUCT,
                            $productId,
                            $operation['quantity'],
                            $operation['reason'],
                            $actorId,
                            $operation['key'],
                        );
                    }

                    file_put_contents($resultFiles[$index], json_encode(['stock_id' => $result], JSON_THROW_ON_ERROR));
                } catch (Throwable $exception) {
                    file_put_contents($resultFiles[$index], json_encode([
                        'error' => $exception::class.': '.$exception->getMessage(),
                    ], JSON_THROW_ON_ERROR));
                }

                exit(0);
            }

            $children[] = $pid;
        }

        $deadline = microtime(true) + 10;
        while ((! file_exists($readyFiles[0]) || ! file_exists($readyFiles[1])) && microtime(true) < $deadline) {
            usleep(10_000);
        }

        self::assertFileExists($readyFiles[0]);
        self::assertFileExists($readyFiles[1]);

        // Let both workers reach the locked stock row before releasing it.
        usleep(300_000);
        DB::connection()->commit();

        foreach (array_slice($children, -2) as $pid) {
            pcntl_waitpid($pid, $status);
            self::assertSame(0, pcntl_wexitstatus($status));
        }

        foreach ($resultFiles as $file) {
            self::assertFileExists($file);
            $result = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
            self::assertArrayNotHasKey('error', $result, $result['error'] ?? '');
            self::assertSame($stockId, $result['stock_id']);
        }
    }
}
