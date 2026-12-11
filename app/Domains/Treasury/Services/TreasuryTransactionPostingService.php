<?php

declare(strict_types=1);

namespace App\Domains\Treasury\Services;

use App\Domains\Identity\Users\Models\User;
use App\Domains\Treasury\Models\TreasuryAccount;
use App\Domains\Treasury\Models\TreasuryCategory;
use App\Domains\Treasury\Models\TreasuryTransaction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\DatabaseManager;
use Illuminate\Validation\ValidationException;
use LogicException;

final class TreasuryTransactionPostingService
{
    public function __construct(private readonly DatabaseManager $database) {}

    public function postIncome(User $actor, array $attributes): TreasuryTransaction
    {
        return $this->post($actor, $attributes, 'income');
    }

    public function postExpense(User $actor, array $attributes): TreasuryTransaction
    {
        return $this->post($actor, $attributes, 'expense');
    }

    private function post(User $actor, array $attributes, string $type): TreasuryTransaction
    {
        $cooperativeId = $this->cooperativeScope($actor);
        $validated = validator($attributes, [
            'account_id' => ['required', 'string', 'size:26'],
            'category_id' => ['required', 'string', 'size:26'],
            'amount' => ['required', 'string', 'regex:/^\d{1,12}(?:\.\d{1,2})?$/'],
            'occurred_on' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:500'],
            'idempotency_key' => ['nullable', 'string', 'max:160'],
        ])->validate();

        $amountCents = $this->toCents($validated['amount']);
        if ($amountCents <= 0) {
            throw ValidationException::withMessages(['amount' => 'Le montant doit être supérieur à zéro.']);
        }

        return $this->database->transaction(function () use ($actor, $cooperativeId, $validated, $type, $amountCents): TreasuryTransaction {
            if (! empty($validated['idempotency_key'])) {
                $existing = TreasuryTransaction::query()
                    ->where('idempotency_key', $validated['idempotency_key'])
                    ->first();

                if ($existing !== null) {
                    if ($existing->cooperative_id !== $cooperativeId
                        || $existing->transaction_type !== $type
                        || $existing->account_id !== $validated['account_id']
                        || $existing->category_id !== $validated['category_id']
                        || $this->toCents((string) $existing->amount) !== $amountCents
                        || (string) $existing->occurred_on->toDateString() !== (string) $validated['occurred_on']
                        || $existing->description !== ($validated['description'] ?? null)) {
                        throw ValidationException::withMessages([
                            'idempotency_key' => 'Cette clé a déjà été utilisée pour une autre opération.',
                        ]);
                    }

                    return $existing;
                }
            }

            $account = TreasuryAccount::query()
                ->where('cooperative_id', $cooperativeId)
                ->where('is_active', true)
                ->whereKey($validated['account_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $category = TreasuryCategory::query()
                ->where('cooperative_id', $cooperativeId)
                ->where('category_type', $type)
                ->where('is_active', true)
                ->whereKey($validated['category_id'])
                ->firstOrFail();

            if ($account->currency !== 'MAD') {
                throw new LogicException('La devise du compte n’est pas prise en charge dans Treasury V1.');
            }

            $beforeCents = $this->toCents((string) $account->current_balance);
            $afterCents = $type === 'income'
                ? $beforeCents + $amountCents
                : $beforeCents - $amountCents;

            $transaction = TreasuryTransaction::query()->create([
                'cooperative_id' => $cooperativeId,
                'account_id' => (string) $account->getKey(),
                'category_id' => (string) $category->getKey(),
                'transaction_type' => $type,
                'status' => 'posted',
                'amount' => $this->fromCents($amountCents),
                'currency' => $account->currency,
                'occurred_on' => $validated['occurred_on'],
                'description' => $validated['description'] ?? null,
                'idempotency_key' => $validated['idempotency_key'] ?? null,
                'balance_before' => $this->fromCents($beforeCents),
                'balance_after' => $this->fromCents($afterCents),
                'created_by' => (string) $actor->getKey(),
                'posted_by' => (string) $actor->getKey(),
                'posted_at' => now(),
            ]);

            $account->forceFill([
                'current_balance' => $this->fromCents($afterCents),
                'updated_by' => (string) $actor->getKey(),
            ])->save();

            return $transaction;
        }, 3);
    }

    private function cooperativeScope(User $actor): string
    {
        if (! $actor->hasRole('cooperative_admin') || $actor->cooperativeId() === null) {
            throw new AuthorizationException('Seul l’administrateur de la coopérative peut comptabiliser une opération.');
        }

        return $actor->cooperativeId();
    }

    private function toCents(string $amount): int
    {
        if (preg_match('/^(-?)(\d{1,12})(?:\.(\d{1,2}))?$/', $amount, $matches) !== 1) {
            throw ValidationException::withMessages(['amount' => 'Montant invalide.']);
        }

        $cents = ((int) $matches[2] * 100) + (int) str_pad($matches[3] ?? '', 2, '0');

        return ($matches[1] ?? '') === '-' ? -$cents : $cents;
    }

    private function fromCents(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $absolute = abs($cents);

        return $sign.intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }
}
