<?php

declare(strict_types=1);

namespace App\\Domains\\Accounting\\Services;

use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * Produces a transparent straight-line depreciation forecast.
 *
 * This is a calculation/preview service only: it does not create accounting
 * entries, approve statutory policies or decide the applicable PCSC useful life.
 * Every policy input must be supplied explicitly by a caller.
 */
final class PcscFixedAssetDepreciationCalculator
{
    /**
     * @param array{
     *   acquisition_cost:string,
     *   residual_value:string,
     *   useful_life_years:int,
     *   in_service_date:string,
     *   as_of_date:string
     * } $input
     * @return array{
     *   method:string,
     *   currency_precision:int,
     *   acquisition_cost:string,
     *   residual_value:string,
     *   depreciable_base:string,
     *   useful_life_years:int,
     *   in_service_date:string,
     *   as_of_date:string,
     *   accumulated_depreciation:string,
     *   net_book_value:string,
     *   remaining_depreciable_base:string,
     *   schedule:list<array{period_start:string,period_end:string,days:int,period_days:int,annual_depreciation:string,amount:string,accumulated_depreciation:string,net_book_value:string}>
     * }
     */
    public function straightLine(array $input): array
    {
        $cost = $this->cents($input['acquisition_cost'] ?? null, 'acquisition cost');
        $residual = $this->cents($input['residual_value'] ?? null, 'residual value');
        $life = $input['useful_life_years'] ?? null;
        if (! is_int($life) || $life < 1 || $life > 100) {
            throw new InvalidArgumentException('Useful life must be an integer between 1 and 100 years.');
        }
        if ($cost <= 0 || $residual > $cost) {
            throw new InvalidArgumentException('Residual value must be non-negative and cannot exceed acquisition cost.');
        }

        $serviceDate = $this->date($input['in_service_date'] ?? null, 'in-service date');
        $asOfDate = $this->date($input['as_of_date'] ?? null, 'calculation date');
        if ($asOfDate < $serviceDate) {
            throw new InvalidArgumentException('Calculation date cannot precede the in-service date.');
        }

        $base = $cost - $residual;
        $annual = $this->roundRatio($base, $life);
        $remaining = $base;
        $accumulated = 0;
        $schedule = [];

        for ($year = 0; $year < $life && $remaining > 0; $year++) {
            $periodStart = $this->anniversary($serviceDate, $year);
            $nextAnniversary = $this->anniversary($serviceDate, $year + 1);
            $periodEnd = $nextAnniversary->modify('-1 day');
            if ($periodStart > $asOfDate) {
                break;
            }

            $effectiveEnd = $periodEnd < $asOfDate ? $periodEnd : $asOfDate;
            $periodDays = (int) $periodStart->diff($nextAnniversary)->format('%a');
            $elapsedDays = (int) $periodStart->diff($effectiveEnd->modify('+1 day'))->format('%a');

            if ($effectiveEnd >= $periodEnd) {
                $amount = $year === $life - 1 ? $remaining : min($remaining, $annual);
            } else {
                $amount = min($remaining, $this->roundRatio($annual * $elapsedDays, $periodDays));
            }

            $remaining -= $amount;
            $accumulated += $amount;
            $schedule[] = [
                'period_start' => $periodStart->format('Y-m-d'),
                'period_end' => $effectiveEnd->format('Y-m-d'),
                'days' => $elapsedDays,
                'period_days' => $periodDays,
                'annual_depreciation' => $this->money($annual),
                'amount' => $this->money($amount),
                'accumulated_depreciation' => $this->money($accumulated),
                'net_book_value' => $this->money($cost - $accumulated),
            ];

            if ($effectiveEnd < $periodEnd) {
                break;
            }
        }

        return [
            'method' => 'straight_line',
            'currency_precision' => 2,
            'acquisition_cost' => $this->money($cost),
            'residual_value' => $this->money($residual),
            'depreciable_base' => $this->money($base),
            'useful_life_years' => $life,
            'in_service_date' => $serviceDate->format('Y-m-d'),
            'as_of_date' => $asOfDate->format('Y-m-d'),
            'accumulated_depreciation' => $this->money($accumulated),
            'net_book_value' => $this->money($cost - $accumulated),
            'remaining_depreciable_base' => $this->money($remaining),
            'schedule' => $schedule,
        ];
    }

    private function cents(mixed $value, string $field): int
    {
        if (! is_string($value) || preg_match('/\\A\\d{1,13}(?:\\.\\d{1,2})?\\z/', $value) !== 1) {
            throw new InvalidArgumentException(ucfirst($field).' must be a non-negative decimal string with at most two decimal places.');
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0', STR_PAD_RIGHT);
    }

    private function date(mixed $value, string $field): DateTimeImmutable
    {
        if (! is_string($value)) {
            throw new InvalidArgumentException('A valid '.$field.' in YYYY-MM-DD format is required.');
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException('A valid '.$field.' in YYYY-MM-DD format is required.');
        }

        return $date;
    }

    private function anniversary(DateTimeImmutable $start, int $years): DateTimeImmutable
    {
        $year = (int) $start->format('Y') + $years;
        $month = (int) $start->format('n');
        $day = (int) $start->format('j');
        $lastDay = (int) (new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month)))
            ->modify('last day of this month')->format('j');

        return $start->setDate($year, $month, min($day, $lastDay))->setTime(0, 0);
    }

    private function roundRatio(int $numerator, int $denominator): int
    {
        if ($denominator <= 0 || $numerator < 0 || $numerator > PHP_INT_MAX - intdiv($denominator, 2)) {
            throw new InvalidArgumentException('Depreciation calculation exceeds the supported integer range.');
        }

        return intdiv($numerator + intdiv($denominator, 2), $denominator);
    }

    private function money(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
