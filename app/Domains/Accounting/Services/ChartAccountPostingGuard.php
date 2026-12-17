<?php

declare(strict_types=1);

namespace App\\Domains\\Accounting\\Services;

use App\\Domains\\Accounting\\Models\\AccountingChartAccount;
use InvalidArgumentException;

final class ChartAccountPostingGuard
{
    public function assertPostable(string $chartVersionId, string $accountCode): AccountingChartAccount
    {
        $account = AccountingChartAccount::query()
            ->with('chartVersion')
            ->where('chart_version_id', $chartVersionId)
            ->where('code', $accountCode)
            ->first();

        if ($account === null || ! $account->isEligibleForPosting()) {
            throw new InvalidArgumentException(
                sprintf('PCSC account %s is unknown, non-postable, or not validated in the selected published chart.', $accountCode)
            );
        }

        return $account;
    }
}
