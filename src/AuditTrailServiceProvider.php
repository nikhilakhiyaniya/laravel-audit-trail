<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\AuditTrail;

use Illuminate\Support\ServiceProvider;
use NikhilAkhiyaniya\AuditTrail\Contracts\AuditStore;
use NikhilAkhiyaniya\AuditTrail\Stores\DatabaseAuditStore;

class AuditTrailServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/audit-trail.php', 'audit-trail');

        $this->app->singleton(DiffCalculator::class, function ($app) {
            return new DiffCalculator(
                ignoredAttributes: (array) $app['config']->get('audit-trail.ignored_attributes', []),
                redactedAttributes: (array) $app['config']->get('audit-trail.redacted_attributes', []),
            );
        });

        $this->app->singleton(AuditStore::class, function ($app) {
            return new DatabaseAuditStore(
                $app['db']->connection(),
                (string) $app['config']->get('audit-trail.table', 'audit_logs'),
            );
        });

        $this->app->singleton(AuditRecorder::class, function ($app) {
            return new AuditRecorder(
                $app->make(AuditStore::class),
                $app->make(DiffCalculator::class),
            );
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/audit-trail.php' => $this->app->configPath('audit-trail.php'),
            ], 'audit-trail-config');

            $this->publishes([
                __DIR__ . '/../database/migrations/' => $this->app->databasePath('migrations'),
            ], 'audit-trail-migrations');
        }
    }
}
