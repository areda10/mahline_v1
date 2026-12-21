<?php

declare(strict_types=1);

namespace App\Domains\Accounting\Http\Controllers;

use App\Domains\Accounting\Services\AccountingReportService;
use App\Domains\Cooperatives\Models\Cooperative;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class AccountingReportsController
{
    public function index(Request $request, string $cooperativeId, AccountingReportService $reports): View
    {
        $cooperative = $this->authorizedCooperative($request, $cooperativeId);
        $request->merge([
            'starts_on' => $request->input('starts_on') ?: now()->startOfYear()->toDateString(),
            'ends_on' => $request->input('ends_on') ?: now()->toDateString(),
        ]);
        $filters = $request->validate([
            'report' => ['nullable', Rule::in(['trial_balance', 'general_ledger'])],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'account_code' => ['nullable', 'string', 'regex:/\A\d{3,12}\z/'],
            'currency' => ['nullable', Rule::in(['MAD'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $reportType = $filters['report'] ?? 'trial_balance';
        $startsOn = $filters['starts_on'];
        $endsOn = $filters['ends_on'];
        $currency = $filters['currency'] ?? 'MAD';
        $trialBalance = $reports->trialBalance($cooperativeId, $startsOn, $endsOn, null, null, $currency);
        $generalLedger = null;

        if ($reportType === 'general_ledger' && ! empty($filters['account_code'])) {
            $generalLedger = $reports->generalLedger(
                $cooperativeId,
                $filters['account_code'],
                $startsOn,
                $endsOn,
                null,
                null,
                $currency,
                (int) ($filters['page'] ?? 1),
                100,
            );
        }

        return view('backoffice.accounting.reports.index', [
            'cooperative' => $cooperative,
            'reportType' => $reportType,
            'startsOn' => $startsOn,
            'endsOn' => $endsOn,
            'currency' => ['nullable', Rule::in(['MAD'])],
            'trialBalance' => $trialBalance,
            'generalLedger' => $generalLedger,
            'selectedAccountCode' => $filters['account_code'] ?? null,
        ]);
    }

    public function export(Request $request, string $cooperativeId, AccountingReportService $reports): StreamedResponse
    {
        $cooperative = $this->authorizedCooperative($request, $cooperativeId);
        $request->merge([
            'starts_on' => $request->input('starts_on') ?: now()->startOfYear()->toDateString(),
            'ends_on' => $request->input('ends_on') ?: now()->toDateString(),
        ]);
        $filters = $request->validate([
            'report' => ['nullable', Rule::in(['trial_balance', 'general_ledger'])],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'account_code' => ['nullable', 'string', 'regex:/\A\d{3,12}\z/'],
            'currency' => ['nullable', Rule::in(['MAD'])],
        ]);

        $reportType = $filters['report'] ?? 'trial_balance';
        $startsOn = $filters['starts_on'];
        $endsOn = $filters['ends_on'];
        $currency = $filters['currency'] ?? 'MAD';
        $accountCode = $filters['account_code'] ?? null;

        if ($reportType === 'general_ledger' && $accountCode === null) {
            throw ValidationException::withMessages([
                'account_code' => 'Sélectionnez un compte pour exporter le grand livre.',
            ]);
        }

        $report = $reportType === 'trial_balance'
            ? $reports->trialBalance($cooperativeId, $startsOn, $endsOn, null, null, $currency)
            : $reports->generalLedger($cooperativeId, $accountCode, $startsOn, $endsOn, null, null, $currency, 1, 500);

        Log::info('Accounting report CSV exported.', [
            'cooperative_id' => (string) $cooperative->getKey(),
            'actor_id' => (string) $request->user()->getKey(),
            'report' => $reportType,
            'starts_on' => $startsOn,
            'ends_on' => $endsOn,
            'currency' => ['nullable', Rule::in(['MAD'])],
            'account_code' => $accountCode,
        ]);

        $filename = sprintf('mahline-%s-%s-%s.csv', $reportType, $startsOn, $endsOn);

        return response()->streamDownload(function () use ($report, $reportType, $startsOn, $endsOn, $currency, $reports, $cooperativeId, $accountCode): void {
            $output = fopen('php://output', 'wb');
            if ($output === false) {
                return;
            }

            fwrite($output, "\xEF\xBB\xBF");
            if ($reportType === 'trial_balance') {
                fputcsv($output, [
                    'Version du plan', 'Compte', 'Intitulé', 'Sens normal',
                    'Solde initial débit', 'Solde initial crédit',
                    'Mouvements débit', 'Mouvements crédit',
                    'Solde final débit', 'Solde final crédit', 'Devise', 'Du', 'Au',
                ], ';', '"', '\\');
                foreach ($report['accounts'] as $account) {
                    fputcsv($output, [
                        $this->csvText($account['chart_version_id']),
                        $this->csvText($account['account_code']),
                        $this->csvText($account['account_label_fr'] ?? ''),
                        $this->csvText($account['normal_balance'] ?? ''),
                        $account['opening_debit'], $account['opening_credit'],
                        $account['period_debit'], $account['period_credit'],
                        $account['closing_debit'], $account['closing_credit'],
                        $currency, $startsOn, $endsOn,
                    ], ';', '"', '\\');
                }
                fputcsv($output, [
                    '', 'TOTAL', '', '',
                    $report['totals']['opening_debit'], $report['totals']['opening_credit'],
                    $report['totals']['period_debit'], $report['totals']['period_credit'],
                    $report['totals']['closing_debit'], $report['totals']['closing_credit'],
                    $currency, $startsOn, $endsOn,
                ], ';', '"', '\\');
            } else {
                fputcsv($output, [
                    'Date', 'Journal', 'Numéro écriture', 'Libellé écriture',
                    'N° ligne', 'Libellé ligne', 'Auxiliaire', 'Référence auxiliaire',
                    'Débit', 'Crédit', 'Solde progressif', 'Sens du solde',
                    'Devise', 'Compte', 'Du', 'Au',
                ], ';', '"', '\\');
                fputcsv($output, [
                    $startsOn, '', 'OUVERTURE', 'Solde d’ouverture',
                    '', '', '', '', '', '', $report['opening_balance'],
                    strtoupper($report['opening_side']), $currency, $report['account_code'], $startsOn, $endsOn,
                ], ';', '"', '\\');
                $lastPage = $report['pagination']['last_page'] ?? 1;
                for ($page = 1; $page <= $lastPage; $page++) {
                    $pageReport = $page === 1 ? $report : $reports->generalLedger(
                        $cooperativeId, $accountCode, $startsOn, $endsOn, null, null, $currency, $page, 500
                    );
                    foreach ($pageReport['lines'] as $line) {
                        fputcsv($output, [
                            $line['date'], $this->csvText($line['journal_code']),
                            $this->csvText($line['entry_number']), $this->csvText($line['entry_description']),
                            $line['line_number'], $this->csvText($line['description']),
                            $this->csvText($line['auxiliary_type'] ?? ''),
                            $this->csvText($line['auxiliary_id'] ?? ''),
                            $line['debit'], $line['credit'], $line['running_balance'],
                            strtoupper($line['running_side']), $currency, $report['account_code'], $startsOn, $endsOn,
                        ], ';', '"', '\\');
                    }
                }
                fputcsv($output, [
                    '', '', '', 'TOTAL PÉRIODE', '', '', '', '',
                    $report['total_debit'], $report['total_credit'], $report['closing_balance'],
                    strtoupper($report['closing_side']), $currency, $report['account_code'], $startsOn, $endsOn,
                ], ';', '"', '\\');
            }

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function csvText(mixed $value): string
    {
        $text = (string) $value;

        return preg_match('/\A[\s\x00-\x1F]*[=+@-]/u', $text) === 1 ? "'".$text : $text;
    }

    private function authorizedCooperative(Request $request, string $cooperativeId): Cooperative
    {
        $actor = $request->user();
        abort_unless($actor !== null && $actor->hasPermission('accounting.reports.view'), 403);

        if ($actor->hasRole('cooperative_admin')) {
            abort_unless($actor->cooperativeId() === $cooperativeId, 403);
        } elseif ($actor->hasRole('super_admin')) {
            abort_unless($actor->cooperatives()->whereKey($cooperativeId)->exists(), 403);
        } else {
            abort_unless($actor->hasRole('super_admin_root'), 403);
        }

        return Cooperative::query()->whereKey($cooperativeId)->firstOrFail();
    }
}
