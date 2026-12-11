<?php

declare(strict_types=1);

namespace App\Domains\Treasury\Services;

use App\Domains\Identity\Users\Models\User;
use App\Domains\Treasury\Models\TreasuryAccount;
use App\Domains\Treasury\Models\TreasuryCategory;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class TreasuryAccountManagementService
{
    public function createAccount(User $actor, array $attributes): TreasuryAccount
    {
        $cooperativeId = $this->cooperativeScope($actor);

        $validated = Validator::make($attributes, [
            'name' => ['required', 'string', 'max:120'],
            'account_type' => ['required', 'in:cash,bank'],
            'currency' => ['sometimes', 'required', 'in:MAD'],
            'opening_balance' => ['sometimes', 'required', 'regex:/^\d{1,12}(?:\.\d{1,2})?$/'],
            'institution_name' => ['nullable', 'string', 'max:160'],
            'account_reference' => ['nullable', 'string', 'max:80'],
        ])->validate();

        $openingBalance = $validated['opening_balance'] ?? '0.00';

        return TreasuryAccount::query()->create([
            'cooperative_id' => $cooperativeId,
            'name' => trim($validated['name']),
            'account_type' => $validated['account_type'],
            'currency' => $validated['currency'] ?? 'MAD',
            'opening_balance' => $openingBalance,
            'current_balance' => $openingBalance,
            'institution_name' => $validated['institution_name'] ?? null,
            'account_reference' => $validated['account_reference'] ?? null,
            'is_active' => true,
            'created_by' => (string) $actor->getKey(),
            'updated_by' => (string) $actor->getKey(),
        ]);
    }

    public function createCategory(User $actor, array $attributes): TreasuryCategory
    {
        $cooperativeId = $this->cooperativeScope($actor);

        $validated = Validator::make($attributes, [
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'category_type' => ['required', 'in:income,expense'],
        ])->validate();

        return TreasuryCategory::query()->create([
            'cooperative_id' => $cooperativeId,
            'name' => trim($validated['name']),
            'slug' => $validated['slug'],
            'category_type' => $validated['category_type'],
            'is_active' => true,
            'created_by' => (string) $actor->getKey(),
        ]);
    }

    private function cooperativeScope(User $actor): string
    {
        if (! $actor->hasRole('cooperative_admin') || $actor->cooperativeId() === null) {
            throw new AuthorizationException('Seul l’administrateur de la coopérative peut gérer sa trésorerie.');
        }

        return $actor->cooperativeId();
    }
}
