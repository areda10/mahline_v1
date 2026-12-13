<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domains\Identity\Retention\Services\IdentityRetentionService;
use Illuminate\Console\Command;

final class PruneIdentityRetentionRecords extends Command
{
    protected $signature = 'identity:retention:prune';

    protected $description = 'Purge expired Identity credentials and eligible retained session/device records.';

    public function handle(IdentityRetentionService $retention): int
    {
        $deleted = $retention->prune();

        foreach ($deleted as $table => $count) {
            $this->line(sprintf('%s: %d record(s) removed.', $table, $count));
        }

        $this->components->info(sprintf(
            '%d Identity retention record(s) permanently removed.',
            array_sum($deleted),
        ));

        return self::SUCCESS;
    }
}
