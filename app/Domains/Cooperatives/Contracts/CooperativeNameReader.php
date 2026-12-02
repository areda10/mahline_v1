<?php

declare(strict_types=1);

namespace App\Domains\Cooperatives\Contracts;

interface CooperativeNameReader
{
    /**
     * @param  list<string>  $cooperativeIds
     * @return array<string, string>
     */
    public function namesFor(array $cooperativeIds): array;
}
