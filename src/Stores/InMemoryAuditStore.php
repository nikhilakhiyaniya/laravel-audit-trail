<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\AuditTrail\Stores;

use NikhilAkhiyaniya\AuditTrail\AuditEntry;
use NikhilAkhiyaniya\AuditTrail\Contracts\AuditStore;

final class InMemoryAuditStore implements AuditStore
{
    /** @var array<int, AuditEntry> */
    private array $entries = [];

    public function record(AuditEntry $entry): void
    {
        $this->entries[] = $entry;
    }

    /**
     * @return array<int, AuditEntry>
     */
    public function forSubject(string $subjectType, string|int $subjectId): array
    {
        $targetId = (string) $subjectId;

        return array_values(array_filter(
            $this->entries,
            static fn (AuditEntry $entry): bool =>
                $entry->subjectType === $subjectType && $entry->subjectId === $targetId
        ));
    }

    /**
     * @return array<int, AuditEntry>
     */
    public function all(): array
    {
        return $this->entries;
    }
}
