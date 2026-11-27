<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\AuditTrail\Contracts;

use NikhilAkhiyaniya\AuditTrail\AuditEntry;

interface AuditStore
{
    public function record(AuditEntry $entry): void;

    /**
     * @return array<int, AuditEntry>
     */
    public function forSubject(string $subjectType, string|int $subjectId): array;
}
