<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\AuditTrail\Tests\Unit;

use NikhilAkhiyaniya\AuditTrail\AuditEntry;
use NikhilAkhiyaniya\AuditTrail\AuditRecorder;
use NikhilAkhiyaniya\AuditTrail\Stores\InMemoryAuditStore;
use PHPUnit\Framework\TestCase;

final class AuditRecorderTest extends TestCase
{
    public function test_records_field_level_diff_and_verifies_checksum(): void
    {
        $store = new InMemoryAuditStore();
        $recorder = new AuditRecorder($store);

        $entry = $recorder->record(
            event: 'updated',
            subjectType: 'App\\Models\\Invoice',
            subjectId: 101,
            before: ['status' => 'draft', 'amount' => 5000, 'updated_at' => '2026-01-01'],
            after: ['status' => 'paid', 'amount' => 5000, 'updated_at' => '2026-01-02'],
            actorType: 'App\\Models\\User',
            actorId: 7,
            ipAddress: '10.0.0.1',
        );

        $this->assertInstanceOf(AuditEntry::class, $entry);
        $this->assertSame(['status'], $entry->changedFields);
        $this->assertSame(['status' => 'draft'], $entry->oldValues);
        $this->assertSame(['status' => 'paid'], $entry->newValues);
        $this->assertTrue($entry->verifyChecksum());
        $this->assertCount(1, $store->forSubject('App\\Models\\Invoice', 101));
    }

    public function test_redacts_sensitive_attributes_automatically(): void
    {
        $store = new InMemoryAuditStore();
        $recorder = new AuditRecorder($store);

        $entry = $recorder->record(
            event: 'updated',
            subjectType: 'App\\Models\\User',
            subjectId: 5,
            before: ['email' => 'a@b.com', 'password' => 'old_secret', 'stripe_api_key' => 'sk_1'],
            after: ['email' => 'a@b.com', 'password' => 'new_secret', 'stripe_api_key' => 'sk_2'],
        );

        $this->assertNotNull($entry);
        $this->assertSame('[REDACTED]', $entry->oldValues['password']);
        $this->assertSame('[REDACTED]', $entry->newValues['password']);
        $this->assertSame('[REDACTED]', $entry->newValues['stripe_api_key']);
        $this->assertArrayNotHasKey('email', $entry->newValues);
    }

    public function test_skips_no_op_updates_when_only_ignored_fields_change(): void
    {
        $store = new InMemoryAuditStore();
        $recorder = new AuditRecorder($store);

        $entry = $recorder->record(
            event: 'updated',
            subjectType: 'App\\Models\\Tenant',
            subjectId: 3,
            before: ['name' => 'Acme', 'updated_at' => '2026-01-01'],
            after: ['name' => 'Acme', 'updated_at' => '2026-01-02'],
        );

        $this->assertNull($entry);
        $this->assertSame([], $store->all());
    }

    public function test_detects_tampered_checksum(): void
    {
        $store = new InMemoryAuditStore();
        $recorder = new AuditRecorder($store);

        $entry = $recorder->record(
            event: 'created',
            subjectType: 'App\\Models\\Payment',
            subjectId: 88,
            after: ['amount' => 12000],
        );

        $this->assertNotNull($entry);

        $tampered = new AuditEntry(
            event: $entry->event,
            subjectType: $entry->subjectType,
            subjectId: $entry->subjectId,
            actorType: $entry->actorType,
            actorId: $entry->actorId,
            oldValues: $entry->oldValues,
            newValues: ['amount' => 999999],
            changedFields: $entry->changedFields,
            ipAddress: $entry->ipAddress,
            userAgent: $entry->userAgent,
            metadata: $entry->metadata,
            occurredAt: $entry->occurredAt,
            checksum: $entry->checksum,
        );

        $this->assertFalse($tampered->verifyChecksum());
    }
}
