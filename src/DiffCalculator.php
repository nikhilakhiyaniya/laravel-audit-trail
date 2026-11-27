<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\AuditTrail;

final class DiffCalculator
{
    private const REDACTED_VALUE = '[REDACTED]';

    /**
     * @param array<int, string> $ignoredAttributes
     * @param array<int, string> $redactedAttributes
     */
    public function __construct(
        private readonly array $ignoredAttributes = ['updated_at', 'created_at', 'remember_token'],
        private readonly array $redactedAttributes = ['password', 'secret', 'token', 'api_key', 'access_token', 'refresh_token'],
    ) {
    }

    /**
     * Compute changed fields with automatic redaction of sensitive keys.
     *
     * @param array<string, mixed> $before
     * @param array<string, mixed> $after
     * @return array{old: array<string, mixed>, new: array<string, mixed>, fields: array<int, string>}
     */
    public function diff(array $before, array $after): array
    {
        $allKeys = array_unique(array_merge(array_keys($before), array_keys($after)));
        $old = [];
        $new = [];
        $fields = [];

        foreach ($allKeys as $key) {
            $keyName = (string) $key;
            if (in_array($keyName, $this->ignoredAttributes, true)) {
                continue;
            }

            $hasBefore = array_key_exists($keyName, $before);
            $hasAfter = array_key_exists($keyName, $after);
            $beforeVal = $before[$keyName] ?? null;
            $afterVal = $after[$keyName] ?? null;

            if ($hasBefore && $hasAfter && $beforeVal === $afterVal) {
                continue;
            }

            $isSensitive = $this->isSensitive($keyName);
            if ($hasBefore) {
                $old[$keyName] = $isSensitive ? self::REDACTED_VALUE : $beforeVal;
            }
            if ($hasAfter) {
                $new[$keyName] = $isSensitive ? self::REDACTED_VALUE : $afterVal;
            }
            $fields[] = $keyName;
        }

        return [
            'old' => $old,
            'new' => $new,
            'fields' => $fields,
        ];
    }

    private function isSensitive(string $attribute): bool
    {
        $normalized = strtolower($attribute);

        foreach ($this->redactedAttributes as $pattern) {
            if ($normalized === strtolower($pattern) || str_contains($normalized, strtolower($pattern))) {
                return true;
            }
        }

        return false;
    }
}
