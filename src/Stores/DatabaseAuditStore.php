<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\AuditTrail\Stores;

use Illuminate\Database\ConnectionInterface;
use NikhilAkhiyaniya\AuditTrail\AuditEntry;
use NikhilAkhiyaniya\AuditTrail\Contracts\AuditStore;

final class DatabaseAuditStore implements AuditStore
{
    public function __construct(
        private readonly ConnectionInterface $db,
        private readonly string $table = 'audit_logs',
    ) {
    }

    public function record(AuditEntry $entry): void
    {
        $this->db->table($this->table)->insert([
            'event' => $entry->event,
            'subject_type' => $entry->subjectType,
            'subject_id' => $entry->subjectId,
            'actor_type' => $entry->actorType,
            'actor_id' => $entry->actorId,
            'old_values' => json_encode($entry->oldValues, JSON_THROW_ON_ERROR),
            'new_values' => json_encode($entry->newValues, JSON_THROW_ON_ERROR),
            'changed_fields' => json_encode($entry->changedFields, JSON_THROW_ON_ERROR),
            'ip_address' => $entry->ipAddress,
            'user_agent' => $entry->userAgent,
            'metadata' => json_encode($entry->metadata, JSON_THROW_ON_ERROR),
            'checksum' => $entry->checksum,
            'occurred_at' => $entry->occurredAt,
        ]);
    }

    /**
     * @return array<int, AuditEntry>
     */
    public function forSubject(string $subjectType, string|int $subjectId): array
    {
        $rows = $this->db->table($this->table)
            ->where('subject_type', $subjectType)
            ->where('subject_id', (string) $subjectId)
            ->orderBy('id')
            ->get();

        $entries = [];
        foreach ($rows as $row) {
            $entries[] = new AuditEntry(
                event: (string) $row->event,
                subjectType: (string) $row->subject_type,
                subjectId: (string) $row->subject_id,
                actorType: $row->actor_type !== null ? (string) $row->actor_type : null,
                actorId: $row->actor_id !== null ? (string) $row->actor_id : null,
                oldValues: json_decode((string) ($row->old_values ?? '[]'), true, 512, JSON_THROW_ON_ERROR),
                newValues: json_decode((string) ($row->new_values ?? '[]'), true, 512, JSON_THROW_ON_ERROR),
                changedFields: json_decode((string) ($row->changed_fields ?? '[]'), true, 512, JSON_THROW_ON_ERROR),
                ipAddress: $row->ip_address !== null ? (string) $row->ip_address : null,
                userAgent: $row->user_agent !== null ? (string) $row->user_agent : null,
                metadata: json_decode((string) ($row->metadata ?? '[]'), true, 512, JSON_THROW_ON_ERROR),
                occurredAt: (string) $row->occurred_at,
                checksum: (string) $row->checksum,
            );
        }

        return $entries;
    }
}
