<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\AuditTrail;

final class AuditEntry
{
    /**
     * @param array<string, mixed> $oldValues
     * @param array<string, mixed> $newValues
     * @param array<int, string> $changedFields
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public readonly string $event,
        public readonly string $subjectType,
        public readonly string $subjectId,
        public readonly ?string $actorType,
        public readonly ?string $actorId,
        public readonly array $oldValues,
        public readonly array $newValues,
        public readonly array $changedFields,
        public readonly ?string $ipAddress,
        public readonly ?string $userAgent,
        public readonly array $metadata,
        public readonly string $occurredAt,
        public readonly string $checksum,
    ) {
    }

    /**
     * Verify that the entry payload has not been altered since creation.
     */
    public function verifyChecksum(): bool
    {
        return hash_equals($this->checksum, self::computeChecksum(
            event: $this->event,
            subjectType: $this->subjectType,
            subjectId: $this->subjectId,
            actorType: $this->actorType,
            actorId: $this->actorId,
            oldValues: $this->oldValues,
            newValues: $this->newValues,
            occurredAt: $this->occurredAt,
        ));
    }

    /**
     * @param array<string, mixed> $oldValues
     * @param array<string, mixed> $newValues
     */
    public static function computeChecksum(
        string $event,
        string $subjectType,
        string $subjectId,
        ?string $actorType,
        ?string $actorId,
        array $oldValues,
        array $newValues,
        string $occurredAt,
    ): string {
        $canonical = json_encode([
            'event' => $event,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'occurred_at' => $occurredAt,
        ], JSON_THROW_ON_ERROR);

        return hash('sha256', $canonical);
    }
}
