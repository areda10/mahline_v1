<?php

declare(strict_types=1);

namespace App\Domains\Identity\Contracts;

interface DeliveryCarrierAccountProvisioner
{
    public function create(string $name, string $email, string $telephone, string $temporaryPassword, string $createdBy): string;
}
