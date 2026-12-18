<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->foreignId('parent_id')->nullable()->constrained('units');
            $table->timestamps();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->uuid('uuid')->nullable()->unique();
            $table->foreignId('unit_id')->nullable()->constrained();
            $table->boolean('active')->default(true);
        });
        Schema::create('positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained();
            $table->string('name');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        Schema::create('position_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('position_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->date('start_at');
            $table->date('end_at')->nullable();
            $table->timestamps();
            $table->index(['position_id', 'end_at']);
        });
        Schema::create('letters', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('created_by')->constrained('users');
            $table->string('origin_type')->default('internal');
            $table->string('external_sender')->nullable();
            $table->json('sender_snapshot');
            $table->string('number')->nullable()->index();
            $table->date('letter_date')->nullable();
            $table->string('subject');
            $table->longText('body')->nullable();
            $table->string('category')->default('Umum');
            $table->string('priority')->default('normal');
            $table->string('confidentiality')->default('biasa');
            $table->json('draft_recipients')->nullable();
            $table->string('status')->default('draft');
            $table->foreignId('reply_to_id')->nullable()->constrained('letters');
            $table->uuid('idempotency_key');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->unique(['created_by', 'idempotency_key']);
            $table->index(['created_by', 'status', 'created_at']);
        });
        Schema::create('letter_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('letter_id')->constrained();
            $table->foreignId('actor_id')->constrained('users');
            $table->string('kind');
            $table->text('note')->nullable();
            $table->uuid('idempotency_key');
            $table->timestamps();
            $table->unique(['letter_id', 'idempotency_key']);
        });
        Schema::create('letter_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('letter_id')->constrained();
            $table->foreignId('delivery_id')->constrained('letter_deliveries');
            $table->foreignId('user_id')->constrained();
            $table->string('role')->default('to');
            $table->json('recipient_snapshot');
            $table->timestamp('delivered_at');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->unique(['delivery_id', 'user_id']);
            $table->index(['user_id', 'read_at', 'delivered_at']);
        });
        Schema::create('letter_mailboxes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('letter_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->timestamp('archived_at')->nullable();
            $table->timestamp('starred_at')->nullable();
            $table->timestamps();
            $table->unique(['letter_id', 'user_id']);
            $table->index(['user_id', 'archived_at']);
        });
        Schema::create('letter_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('letter_id')->constrained();
            $table->foreignId('unit_id')->constrained();
            $table->foreignId('registered_by')->constrained('users');
            $table->string('register_type')->default('masuk');
            $table->unsignedInteger('year');
            $table->unsignedInteger('sequence');
            $table->string('agenda_number');
            $table->timestamp('received_at');
            $table->timestamps();
            $table->unique(['unit_id', 'register_type', 'year', 'sequence'], 'agenda_unique');
            $table->unique(['letter_id', 'unit_id']);
        });
        Schema::create('disposition_actions', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });
        Schema::create('dispositions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('letter_id')->constrained();
            $table->foreignId('created_by')->constrained('users');
            $table->unsignedBigInteger('parent_recipient_id')->nullable();
            $table->unsignedInteger('depth')->default(1);
            $table->text('instruction')->nullable();
            $table->json('creator_snapshot');
            $table->uuid('idempotency_key');
            $table->timestamp('issued_at');
            $table->timestamps();
            $table->unique(['created_by', 'idempotency_key']);
        });
        Schema::create('disposition_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('disposition_id')->constrained();
            $table->foreignId('delivery_recipient_id')->constrained('letter_recipients');
            $table->foreignId('user_id')->constrained();
            $table->json('recipient_snapshot');
            $table->json('actions');
            $table->text('instruction')->nullable();
            $table->string('status')->default('pending');
            $table->timestamp('due_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['disposition_id', 'user_id']);
            $table->index(['user_id', 'status', 'due_at']);
        });
        Schema::table('dispositions', fn (Blueprint $table) => $table->foreign('parent_recipient_id')->references('id')->on('disposition_recipients'));
        Schema::create('disposition_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipient_id')->constrained('disposition_recipients');
            $table->foreignId('created_by')->constrained('users');
            $table->text('body');
            $table->string('review_status')->nullable();
            $table->text('review_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('letter_attachments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('letter_id')->constrained();
            $table->foreignId('response_id')->nullable()->constrained('disposition_responses');
            $table->foreignId('uploaded_by')->constrained('users');
            $table->string('storage_key');
            $table->string('original_name');
            $table->string('mime');
            $table->unsignedBigInteger('size');
            $table->string('checksum', 64);
            $table->string('scan_status');
            $table->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users');
            $table->string('action');
            $table->string('resource_type');
            $table->unsignedBigInteger('resource_id');
            $table->foreignId('letter_id')->nullable()->constrained();
            $table->json('actor_snapshot');
            $table->timestamps();
            $table->index(['letter_id', 'created_at']);
        });
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
        Schema::create('outbox_events', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained();
            $table->uuid('letter_uuid');
            $table->string('kind');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['published_at', 'id']);
        });
    }

    public function down(): void
    {
        Schema::table('dispositions', fn (Blueprint $table) => $table->dropForeign(['parent_recipient_id']));
        foreach (['outbox_events', 'notifications', 'audit_logs', 'letter_attachments', 'disposition_responses', 'disposition_recipients', 'dispositions', 'disposition_actions', 'letter_registrations', 'letter_mailboxes', 'letter_recipients', 'letter_deliveries', 'letters', 'position_assignments', 'positions'] as $name) {
            Schema::dropIfExists($name);
        }
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['unit_id']);
            $table->dropColumn(['uuid', 'unit_id', 'active']);
        });
        Schema::dropIfExists('units');
    }
};
