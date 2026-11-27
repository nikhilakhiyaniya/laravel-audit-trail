# Laravel Audit Trail

[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)
[![PHP Version](https://img.shields.io/badge/PHP-8.2%2B-777BB4.svg)](https://www.php.net/)
[![Laravel](https://img.shields.io/badge/Laravel-10.x%20%7C%2011.x%20%7C%2012.x-FF2D20.svg)](https://laravel.com/)

Tamper-evident field-level audit logging, automatic sensitive data redaction, and actor attribution for multi-tenant Laravel SaaS applications.

## Key Architectural Highlights

- **Field-Level Diffing:** Records only the exact attributes that changed between `before` and `after` states, skipping no-op updates.
- **Automatic PII & Secret Redaction:** Masks `password`, `token`, `secret`, and `api_key` attributes with `[REDACTED]` before persistence.
- **SHA-256 Integrity Checksum:** Computes a deterministic checksum over every entry (`verifyChecksum()`) to detect post-hoc log tampering.
- **Pluggable Storage:** Ships with `DatabaseAuditStore` for production and `InMemoryAuditStore` for isolated unit tests.

## Architecture & Audit Flow

```mermaid
flowchart LR
    A["Domain / Model Change"] --> B["DiffCalculator"]
    B --> C{"Any Non-Ignored\nFields Changed?"}
    C -- No --> D["Skip No-Op"]
    C -- Yes --> E["Redact Sensitive Keys"]
    E --> F["Compute SHA-256 Checksum"]
    F --> G["AuditStore::record()"]
```

## Installation & Setup

```bash
composer require nikhilakhiyaniya/laravel-audit-trail
```

Publish configuration and migrations:

```bash
php artisan vendor:publish --tag=audit-trail-config
php artisan vendor:publish --tag=audit-trail-migrations
php artisan migrate
```

## Quick Start

```php
use NikhilAkhiyaniya\AuditTrail\AuditRecorder;

$recorder = app(AuditRecorder::class);

$entry = $recorder->record(
    event: 'updated',
    subjectType: Invoice::class,
    subjectId: $invoice->id,
    before: ['status' => 'pending', 'amount' => 15000],
    after: ['status' => 'paid', 'amount' => 15000],
    actorType: User::class,
    actorId: auth()->id(),
    ipAddress: request()->ip(),
);
```

## Running Tests

```bash
composer test
```

## License

MIT License. See [LICENSE](LICENSE) for details.
