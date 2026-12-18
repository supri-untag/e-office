<?php

namespace Tests\Feature;

use App\Models\Letter;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OfficeAccessTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected $seed = true;

    public function test_guest_is_redirected_and_ordinary_user_cannot_manage_masters(): void
    {
        $this->get('/letters/inbox')->assertRedirect('/login');
        $user = User::factory()->create()->assignRole('User');
        $this->actingAs($user)->get('/admin/users')->assertForbidden();
        $this->post('/admin/users', ['name' => 'Tidak boleh'])->assertForbidden();
    }

    public function test_administrator_cannot_read_another_users_letter_or_attachment(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create()->assignRole('User');
        $admin = User::factory()->create()->assignRole('Administrator');
        $letter = Letter::factory()->for($owner, 'creator')->sent()->create();
        $attachment = $letter->attachments()->create(['uploaded_by' => $owner->id, 'storage_key' => 'letters/private.pdf', 'original_name' => 'private.pdf', 'mime' => 'application/pdf', 'size' => 10, 'checksum' => str_repeat('a', 64), 'scan_status' => 'validated']);
        Storage::disk('local')->put('letters/private.pdf', 'private');
        $this->actingAs($admin)->get('/letters/'.$letter->uuid)->assertForbidden();
        $this->get('/attachments/'.$attachment->uuid)->assertForbidden();
        $this->get('/letters/inbox?q=private')->assertInertia(fn (Assert $page) => $page->has('letters.data', 0));
        Storage::disk('local')->assertExists('letters/private.pdf');
    }

    public function test_rejects_active_pdf_content_without_storing_or_notifying(): void
    {
        Storage::fake('local');
        $sender = User::factory()->create()->assignRole('User');
        $receiver = User::factory()->create();
        $this->actingAs($sender)->post('/letters', ['subject' => 'Berkas berbahaya', 'body' => 'Uji', 'category' => 'Umum', 'priority' => 'normal', 'confidentiality' => 'biasa', 'recipient_ids' => [$receiver->id], 'intent' => 'send', 'idempotency_key' => (string) Str::uuid(), 'attachments' => [UploadedFile::fake()->createWithContent('aktif.pdf', '%PDF-1.4 /JavaScript (app.alert)')]])->assertSessionHasErrors('attachments');
        $this->assertDatabaseCount('letters', 0);
        $this->assertDatabaseCount('notifications', 0);
        Storage::disk('local')->assertDirectoryEmpty('letters');
    }

    public function test_ignores_client_attempts_to_set_sender_and_sent_state(): void
    {
        $sender = User::factory()->create()->assignRole('User');
        $other = User::factory()->create();
        $this->actingAs($sender)->post('/letters', ['subject' => 'Draft aman', 'category' => 'Umum', 'priority' => 'normal', 'confidentiality' => 'biasa', 'intent' => 'draft', 'idempotency_key' => (string) Str::uuid(), 'created_by' => $other->id, 'status' => 'sent', 'sent_at' => now()->toISOString()])->assertRedirect();
        $this->assertDatabaseHas('letters', ['created_by' => $sender->id, 'status' => 'draft', 'sent_at' => null]);
        $this->assertDatabaseCount('letter_recipients', 0);
    }

    public function test_profile_changes_do_not_escalate_role_or_unit(): void
    {
        $user = User::factory()->create()->assignRole('User');
        $this->actingAs($user)->post('/profile', ['name' => 'Nama baru', 'active' => false, 'roles' => ['Administrator'], 'unit_id' => 999])->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Nama baru', 'active' => true, 'unit_id' => null]);
        $this->assertFalse($user->fresh()->hasRole('Administrator'));
    }

    public function test_private_realtime_channel_rejects_another_account(): void
    {
        $user = User::factory()->create()->assignRole('User');
        $other = User::factory()->create();
        config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.key' => 'test-key', 'broadcasting.connections.reverb.secret' => 'test-secret', 'broadcasting.connections.reverb.app_id' => 'test-app']);
        $this->actingAs($user)->post('/broadcasting/auth', ['channel_name' => 'private-users.'.$other->id, 'socket_id' => '123.456'])->assertForbidden();
    }

    public function test_production_upload_requires_a_working_file_scanner(): void
    {
        Storage::fake('local');
        $sender = User::factory()->create()->assignRole('User');
        $receiver = User::factory()->create();
        $this->withoutMiddleware(PreventRequestForgery::class);
        app()->detectEnvironment(fn () => 'production');
        config(['eoffice.scanner' => null]);
        $this->actingAs($sender)->post('/letters', ['subject' => 'Uji pemindaian produksi', 'body' => 'Pengantar', 'category' => 'Umum', 'priority' => 'normal', 'confidentiality' => 'biasa', 'recipient_ids' => [$receiver->id], 'intent' => 'send', 'idempotency_key' => (string) Str::uuid(), 'attachments' => [UploadedFile::fake()->createWithContent('surat.pdf', "%PDF-1.4\n%%EOF")]])->assertSessionHasErrors(['attachments' => 'Pemindaian berkas harus dikonfigurasi sebelum unggahan produksi.']);
        $this->assertDatabaseCount('letters', 0);
        $this->assertDatabaseCount('notifications', 0);
        Storage::disk('local')->assertDirectoryEmpty('letters');
    }
}
