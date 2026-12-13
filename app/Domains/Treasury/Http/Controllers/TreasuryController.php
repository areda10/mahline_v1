<?php

declare(strict_types=1);

namespace App\Domains\Treasury\Http\Controllers;

use App\Domains\Treasury\Models\TreasuryAccount;
use App\Domains\Treasury\Models\TreasuryCategory;
use App\Domains\Treasury\Models\TreasuryTransaction;
use App\Domains\Treasury\Services\TreasuryAccountManagementService;
use App\Domains\Treasury\Services\TreasuryTransactionPostingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class TreasuryController
{
    public function index(Request $request): View
    {
        $cooperativeId = $this->cooperativeId($request);

        return view('backoffice.treasury.index', [
            'accounts' => TreasuryAccount::query()
                ->where('cooperative_id', $cooperativeId)
                ->orderBy('name')
                ->get(),
            'incomeCategories' => TreasuryCategory::query()
                ->where('cooperative_id', $cooperativeId)
                ->where('category_type', 'income')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
            'expenseCategories' => TreasuryCategory::query()
                ->where('cooperative_id', $cooperativeId)
                ->where('category_type', 'expense')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
            'transactions' => TreasuryTransaction::query()
                ->with(['account', 'category'])
                ->where('cooperative_id', $cooperativeId)
                ->orderByDesc('occurred_on')
                ->orderByDesc('created_at')
                ->limit(50)
                ->get(),
        ]);
    }

    public function storeAccount(Request $request, TreasuryAccountManagementService $service): RedirectResponse
    {
        $service->createAccount($request->user(), $request->all());

        return redirect()->route('backoffice.treasury.index')->with('success', __('treasury.account_created'));
    }

    public function storeCategory(Request $request, TreasuryAccountManagementService $service): RedirectResponse
    {
        $service->createCategory($request->user(), $request->all());

        return redirect()->route('backoffice.treasury.index')->with('success', __('treasury.category_created'));
    }

    public function storeIncome(Request $request, TreasuryTransactionPostingService $service): RedirectResponse
    {
        $service->postIncome($request->user(), $request->all());

        return redirect()->route('backoffice.treasury.index')->with('success', __('treasury.income_posted'));
    }

    public function storeExpense(Request $request, TreasuryTransactionPostingService $service): RedirectResponse
    {
        $service->postExpense($request->user(), $request->all());

        return redirect()->route('backoffice.treasury.index')->with('success', __('treasury.expense_posted'));
    }

    private function cooperativeId(Request $request): string
    {
        $cooperativeId = $request->user()->cooperativeId();

        abort_if($cooperativeId === null, 403);

        return $cooperativeId;
    }
}
