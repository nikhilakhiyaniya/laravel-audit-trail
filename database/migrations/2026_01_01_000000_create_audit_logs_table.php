<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $tableName = (string) config('audit-trail.table', 'audit_logs');

        Schema::create($tableName, function (Blueprint $table): void {
            $table->id();
            $table->string('event', 64);
            $table->string('subject_type');
            $table->string('subject_id', 64);
            $table->string('actor_type')->nullable();
            $table->string('actor_id', 64)->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->json('changed_fields')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->json('metadata')->nullable();
            $table->string('checksum', 64);
            $table->timestamp('occurred_at');

            $table->index(['subject_type', 'subject_id']);
            $table->index(['actor_type', 'actor_id']);
            $table->index('occurred_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists((string) config('audit-trail.table', 'audit_logs'));
    }
};
