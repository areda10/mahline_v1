<?php

declare(strict_types=1);

namespace App\Domains\Cooperatives\Services;

use App\Domains\Cooperatives\Contracts\CooperativeNameReader;
use App\Domains\Cooperatives\Models\Cooperative;

final class CooperativeNameQueryService implements CooperativeNameReader
{
    public function namesFor(array $cooperativeIds): array
    {
        if ($cooperativeIds === []) {
            return [];
        }

        return Cooperative::query()
            ->whereIn('id', array_values(array_unique($cooperativeIds)))
            ->pluck('name', 'id')
            ->map(static fn ($name): string => (string) $name)
            ->all();
    }
}
