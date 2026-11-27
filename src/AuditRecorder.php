<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\AuditTrail;

use NikhilAkhiyaniya\AuditTrail\Contracts\AuditStore;

final class AuditRecorder
{
    public function __construct(
        private readonly AuditStore $store,
        private readonly DiffCalculator $diffCalculator = new DiffCalculator(),
    ) {
    }

    /**
     * Record an audit event with field-level diffing and a SHA-256 integrity checksum.
     *
     * @param array<string, mixed> $before
     * @param array<string, mixed> $after
     * @param array<string, mixed> $metadata
     */
    public function record(
        string $event,
        string $subjectType,
        string|int $subjectId,
        array $before = [],
        array $after = [],
        ?string $actorType = null,
        string|int|null $actorId = null,
        ?string $ipAddress = null,
        ?string $userAgent = null,
        array $metadata = [],
        ?string $occurredAt = null,
    ): ?AuditEntry {
        $diff = $this->diffCalculator->diff($before, $after);

        // Skip recording no-op updates where only ignored fields changed.
        if ($event === 'updated' && $diff['fields'] === []) {
            return null;
        }

        $timestamp = $occurredAt ?? gmdate('c');
        $resolvedSubjectId = (string) $subjectId;
        $resolvedActorId = $actorId !== null ? (string) $actorId : null;

        $checksum = AuditEntry::computeChecksum(
            event: $event,
            subjectType: $subjectType,
            subjectId: $resolvedSubjectId,
            actorType: $actorType,
            actorId: $resolvedActorId,
            oldValues: $diff['old'],
            newValues: $diff['new'],
            occurredAt: $timestamp,
        );

        $entry = new AuditEntry(
            event: $event,
            subjectType: $subjectType,
            subjectId: $resolvedSubjectId,
            actorType: $actorType,
            actorId: $resolvedActorId,
            oldValues: $diff['old'],
            newValues: $diff['new'],
            changedFields: $diff['fields'],
            ipAddress: $ipAddress,
            userAgent: $userAgent,
            metadata: $metadata,
            occurredAt: $timestamp,
            checksum: $checksum,
        );

        $this->store->record($entry);

        return $entry;
    }
}
