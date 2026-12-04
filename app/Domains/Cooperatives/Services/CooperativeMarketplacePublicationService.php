<?php

declare(strict_types=1);

namespace App\Domains\Cooperatives\Services;

use App\Domains\Audit\Contracts\AuditWriter;
use App\Domains\Cooperatives\Enums\CooperativeStatus;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Users\Models\User;
use App\Shared\Contracts\ActorContextProvider;
use App\Shared\DTOs\AuditEntryDTO;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use DomainException;

final class CooperativeMarketplacePublicationService
{
    public function __construct(
        private readonly AuditWriter $audit,
        private readonly ActorContextProvider $actors,
    ) {}

    public function publish(string $actorId, Cooperative $cooperative): Cooperative
    {
        return $this->changePublication($actorId, $cooperative, true);
    }

    public function unpublish(string $actorId, Cooperative $cooperative): Cooperative
    {
        return $this->changePublication($actorId, $cooperative, false);
    }

    private function changePublication(string $actorId, Cooperative $cooperative, bool $publish): Cooperative
    {
        $actor = $this->actors->forUserId($actorId);

        if (! $actor->authorized || ! $actor->hasRole('super_admin_root')) {
            throw new AuthorizationException('Only an authorized super_admin_root may manage marketplace publication.');
        }

        return DB::transaction(function () use ($actor, $cooperative, $publish): Cooperative {
            $locked = Cooperative::query()->lockForUpdate()->findOrFail($cooperative->getKey());

            if ($publish && $locked->status !== CooperativeStatus::ACTIVE) {
                throw new DomainException('Seules les coopératives actives peuvent être publiées sur la marketplace.');
            }

            $alreadyPublished = $locked->marketplace_published_at !== null;

            if ($alreadyPublished === $publish) {
                return $locked;
            }

            $before = [
                'marketplace_published_at' => $locked->marketplace_published_at?->toISOString(),
                'marketplace_published_by' => $locked->marketplace_published_by,
            ];

            $locked->marketplace_published_at = $publish ? now() : null;
            $locked->marketplace_published_by = $publish ? (string) $actor->id : null;
            $locked->save();

            $after = [
                'marketplace_published_at' => $locked->marketplace_published_at?->toISOString(),
                'marketplace_published_by' => $locked->marketplace_published_by,
            ];

            $this->audit->record(new AuditEntryDTO(
                eventKey: $publish ? 'cooperatives.marketplace_published' : 'cooperatives.marketplace_unpublished',
                action: $publish ? 'marketplace_published' : 'marketplace_unpublished',
                actorType: $actor->actorType,
                actorId: (string) $actor->id,
                cooperativeId: (string) $locked->getKey(),
                subjectType: Cooperative::class,
                subjectId: (string) $locked->getKey(),
                oldValues: $before,
                newValues: $after,
                metadata: ['approval_role' => 'super_admin_root'],
            ));

            return $locked->fresh();
        });
    }
}
