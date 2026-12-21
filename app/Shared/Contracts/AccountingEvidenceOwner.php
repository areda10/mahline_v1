<?php

declare(strict_types=1);

namespace App\Shared\Contracts;

interface AccountingEvidenceOwner
{
    public function accountingEvidenceCooperativeId(): string;

    public function accountingEvidenceUploadOpen(): bool;
}
