<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Services;

use App\Domains\Accounting\Models\AccountingChartAccount;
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

    /**
     * Enforce the dimensions declared by the validated PCSC account catalogue.
     *
     * @param  array<string, mixed>  $line
     */
    public function assertLineDimensions(AccountingChartAccount $account, array $line): void
    {
        $operationCategoryCode = $line['operation_category_code'] ?? null;
        if ($account->operation_split_required
            && (! is_string($operationCategoryCode) || trim($operationCategoryCode) === '')) {
            throw new InvalidArgumentException(
                sprintf('PCSC account %s requires an operation category split.', $account->code)
            );
        }

        $auxiliaryType = $line['auxiliary_type'] ?? null;
        $auxiliaryId = $line['auxiliary_id'] ?? null;

        if ($account->auxiliary_type !== null
            && ($auxiliaryType !== $account->auxiliary_type
                || ! is_string($auxiliaryId)
                || trim($auxiliaryId) === '')) {
            throw new InvalidArgumentException(
                sprintf(
                    'PCSC account %s requires an auxiliary reference of type %s with an auxiliary ID.',
                    $account->code,
                    $account->auxiliary_type
                )
            );
        }

        if ($account->is_collective
            && ((! is_string($auxiliaryType) || trim($auxiliaryType) === '')
                || (! is_string($auxiliaryId) || trim($auxiliaryId) === ''))) {
            throw new InvalidArgumentException(
                sprintf('PCSC collective account %s requires an auxiliary type and auxiliary ID.', $account->code)
            );
        }
    }
}
