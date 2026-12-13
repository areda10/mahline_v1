<?php

declare(strict_types=1);

namespace App\Domains\Membership\Services;

use App\Domains\Identity\Users\Models\User;
use App\Domains\Membership\Models\CooperativeMember;
use App\Domains\Membership\Models\CooperativeMemberStatusHistory;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class MembershipRegistryService
{
    private const STATUSES = ['pending', 'active', 'suspended', 'resigned', 'excluded'];

    public function register(User $actor, array $attributes): CooperativeMember
    {
        $cooperativeId = $this->cooperativeScope($actor, 'membership.manage');

        // Normalize human-entered identifiers/names before required and unique rules.
        foreach (['member_number', 'first_name', 'last_name', 'telephone', 'email', 'address'] as $field) {
            if (isset($attributes[$field]) && is_string($attributes[$field])) {
                $attributes[$field] = trim($attributes[$field]);

                if ($attributes[$field] === '') {
                    $attributes[$field] = null;
                }
            }
        }

        $validated = Validator::make($attributes, [
            'member_number' => [
                'required', 'string', 'max:40',
                Rule::unique('cooperative_members', 'member_number')
                    ->where('cooperative_id', $cooperativeId),
            ],
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'telephone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
            'requested_on' => ['nullable', 'date'],
        ])->validate();

        try {
            return DB::transaction(function () use ($actor, $cooperativeId, $validated): CooperativeMember {
                $member = CooperativeMember::query()->create([
                    ...$validated,
                    'cooperative_id' => $cooperativeId,
                    'member_number' => trim($validated['member_number']),
                    'first_name' => trim($validated['first_name']),
                    'last_name' => trim($validated['last_name']),
                    'status' => 'pending',
                    'requested_on' => $validated['requested_on'] ?? now()->toDateString(),
                    'created_by' => (string) $actor->getKey(),
                ]);

                $this->recordStatus($member, null, 'pending', null, $actor);

                return $member;
            });
        } catch (QueryException $exception) {
            // The database unique index is the final guard against concurrent registrations.
            // Convert only a collision on the cooperative/member-number index into a field error.
            $isDuplicateKey = ($exception->errorInfo[0] ?? null) === '23000'
                && (int) ($exception->errorInfo[1] ?? 0) === 1062;
            $isMemberNumberCollision = str_contains($exception->getMessage(), 'coop_members_number_unique');

            if (! $isDuplicateKey || ! $isMemberNumberCollision) {
                throw $exception;
            }

            throw ValidationException::withMessages([
                'member_number' => __('validation.unique', ['attribute' => __('membership.member_number')]),
            ]);
        }
    }

    public function changeStatus(User $actor, string $memberId, string $status, ?string $reason = null): CooperativeMember
    {
        $cooperativeId = $this->cooperativeScope($actor, 'membership.decide');
        if (! in_array($status, self::STATUSES, true)) {
            throw ValidationException::withMessages(['status' => __('membership.validation.invalid_status')]);
        }

        $reason = $reason === null ? null : trim($reason);
        Validator::make(['reason' => $reason], [
            'reason' => ['nullable', 'string', 'max:500'],
        ])->validate();

        return DB::transaction(function () use ($actor, $cooperativeId, $memberId, $status, $reason): CooperativeMember {
            $member = CooperativeMember::query()
                ->where('cooperative_id', $cooperativeId)
                ->whereKey($memberId)
                ->lockForUpdate()
                ->first();

            if ($member === null) {
                throw (new ModelNotFoundException)->setModel(CooperativeMember::class, [$memberId]);
            }

            $current = $member->status;
            $latestHistoryStatus = CooperativeMemberStatusHistory::query()
                ->where('cooperative_member_id', (string) $member->getKey())
                ->orderByDesc('changed_at')
                ->orderByDesc('id')
                ->value('to_status');

            if ($latestHistoryStatus !== null && $latestHistoryStatus !== $current) {
                throw new \LogicException('Le dernier statut de l’historique ne correspond pas au statut actuel du membre.');
            }

            if ($current === $status) {
                return $member;
            }

            $transitions = [
                'pending' => ['active', 'resigned', 'excluded'],
                'active' => ['suspended', 'resigned', 'excluded'],
                'suspended' => ['active', 'resigned', 'excluded'],
                'resigned' => [],
                'excluded' => [],
            ];

            if (! in_array($status, $transitions[$current] ?? [], true)) {
                throw ValidationException::withMessages(['status' => __('membership.validation.transition_not_allowed')]);
            }

            $reason = $reason === null ? null : trim($reason);
            if (in_array($status, ['suspended', 'resigned', 'excluded'], true) && ($reason === null || $reason === '')) {
                throw ValidationException::withMessages(['reason' => __('membership.validation.reason_required')]);
            }

            $member->forceFill([
                'status' => $status,
                'admitted_on' => $status === 'active' ? ($member->admitted_on ?? now()->toDateString()) : $member->admitted_on,
                'ended_on' => in_array($status, ['resigned', 'excluded'], true) ? now()->toDateString() : null,
                'status_reason' => $reason,
                'updated_by' => (string) $actor->getKey(),
            ])->save();

            $this->recordStatus($member, $current, $status, $reason, $actor);

            return $member;
        });
    }

    private function recordStatus(
        CooperativeMember $member,
        ?string $from,
        string $to,
        ?string $reason,
        User $actor,
    ): void {
        $changedAt = now();
        $latestHistory = CooperativeMemberStatusHistory::query()
            ->where('cooperative_member_id', (string) $member->getKey())
            ->orderByDesc('changed_at')
            ->orderByDesc('id')
            ->first();

        if ($latestHistory?->changed_at !== null && $changedAt->lessThanOrEqualTo($latestHistory->changed_at)) {
            $changedAt = $latestHistory->changed_at->copy()->addMicrosecond();
        }

        CooperativeMemberStatusHistory::query()->create([
            'cooperative_member_id' => (string) $member->getKey(),
            'from_status' => $from,
            'to_status' => $to,
            'reason' => $reason,
            'changed_by' => (string) $actor->getKey(),
            'changed_at' => $changedAt,
        ]);
    }

    private function cooperativeScope(User $actor, string $permission): string
    {
        if (! $actor->hasRole('cooperative_admin')
            || ! $actor->hasPermission($permission)
            || $actor->cooperativeId() === null) {
            throw new AuthorizationException('Seul l’administrateur de la coopérative peut gérer ses adhérents.');
        }

        return $actor->cooperativeId();
    }
}
