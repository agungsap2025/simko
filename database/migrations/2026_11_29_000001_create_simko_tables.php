<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unit_types', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->timestamps();
        });
        Schema::create('units', function (Blueprint $t) {
            $t->id();
            $t->foreignId('unit_type_id')->constrained()->restrictOnDelete();
            $t->foreignId('parent_id')->nullable()->constrained('units')->restrictOnDelete();
            $t->string('code')->unique();
            $t->string('name');
            $t->text('profile')->nullable();
            $t->text('duties')->nullable();
            $t->text('authority')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->json('permissions');
            $t->boolean('global_access')->default(false);
            $t->timestamps();
        });
        Schema::create('memberships', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('role_id')->constrained()->restrictOnDelete();
            $t->foreignId('unit_id')->constrained()->restrictOnDelete();
            $t->unique(['user_id', 'role_id', 'unit_id']);
            $t->timestamps();
        });
        Schema::table('users', function (Blueprint $t) {
            $t->boolean('active')->default(true);
        });
        Schema::create('positions', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->text('description')->nullable();
            $t->timestamps();
        });
        Schema::create('appointments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('unit_id')->constrained()->restrictOnDelete();
            $t->foreignId('position_id')->constrained()->restrictOnDelete();
            $t->string('person_name');
            $t->date('starts_on');
            $t->date('ends_on')->nullable();
            $t->timestamps();
        });
        Schema::create('periods', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->date('starts_on');
            $t->date('ends_on');
            $t->boolean('active')->default(false);
            $t->timestamps();
        });
        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->text('value')->nullable();
            $t->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedBigInteger('unit_id')->nullable()->index();
            $t->string('action');
            $t->string('entity');
            $t->unsignedBigInteger('entity_id')->nullable();
            $t->json('before')->nullable();
            $t->json('after')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
        Schema::create('data_sources', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('name');
            $t->string('url');
            $t->string('connector')->nullable();
            $t->boolean('active')->default(false);
            $t->boolean('scheduled')->default(false);
            $t->boolean('permission_confirmed')->default(false);
            $t->boolean('extraction_validated')->default(false);
            $t->timestamps();
        });
        Schema::create('external_identifiers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('unit_id')->constrained()->restrictOnDelete();
            $t->foreignId('data_source_id')->constrained()->restrictOnDelete();
            $t->string('external_id');
            $t->string('external_url')->nullable();
            $t->unique(['data_source_id', 'external_id']);
            $t->unique(['data_source_id', 'unit_id']);
            $t->timestamps();
        });
        Schema::create('sync_runs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('data_source_id')->constrained()->restrictOnDelete();
            $t->string('status');
            $t->unsignedInteger('records')->default(0);
            $t->text('message')->nullable();
            $t->timestamp('started_at');
            $t->timestamp('finished_at')->nullable();
        });
        Schema::create('raw_payloads', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sync_run_id')->constrained()->restrictOnDelete();
            $t->string('url');
            $t->char('sha256', 64);
            $t->longText('body');
            $t->timestamp('fetched_at');
        });
        Schema::create('snapshots', function (Blueprint $t) {
            $t->id();
            $t->foreignId('data_source_id')->constrained()->restrictOnDelete();
            $t->foreignId('unit_id')->constrained()->restrictOnDelete();
            $t->foreignId('sync_run_id')->constrained()->restrictOnDelete();
            $t->string('source_url');
            $t->string('indicator');
            $t->text('value')->nullable();
            $t->string('measure');
            $t->string('period');
            $t->string('validation_status')->default('pending');
            $t->char('fingerprint', 64)->unique();
            $t->timestamp('fetched_at');
            $t->timestamp('approved_at')->nullable();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->index(['unit_id', 'indicator', 'period']);
        });
        Schema::create('document_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->timestamps();
        });
        Schema::create('quality_documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('unit_id')->constrained()->restrictOnDelete();
            $t->foreignId('document_category_id')->constrained()->restrictOnDelete();
            $t->string('number')->unique();
            $t->string('name');
            $t->foreignId('related_document_id')->nullable()->constrained('quality_documents')->restrictOnDelete();
            $t->timestamps();
        });
        Schema::create('document_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('quality_document_id')->constrained()->restrictOnDelete();
            $t->string('version');
            $t->unsignedInteger('revision')->default(0);
            $t->date('approved_on')->nullable();
            $t->date('effective_on')->nullable();
            $t->string('status');
            $t->string('path')->nullable();
            $t->string('original_name')->nullable();
            $t->string('source_url')->nullable();
            $t->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $t->timestamps();
            $t->unique(['quality_document_id', 'version', 'revision']);
        });
    }

    public function down(): void
    {
        foreach (['document_versions', 'quality_documents', 'document_categories', 'snapshots', 'raw_payloads', 'sync_runs', 'external_identifiers', 'data_sources', 'audit_logs', 'settings', 'periods', 'appointments', 'positions', 'memberships', 'roles', 'units', 'unit_types'] as $table) {
            Schema::dropIfExists($table);
        }Schema::table('users', fn (Blueprint $t) => $t->dropColumn('active'));
    }
};
