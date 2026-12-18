<?php

namespace Tests\Feature;

use App\Models\Letter;
use App\Models\LetterRecipient;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LetterWorkflowTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected $seed = true;

    private function payload(array $ids): array
    {
        return ['subject' => 'Rapat koordinasi fakultas', 'body' => 'Mohon hadir pada rapat koordinasi.', 'category' => 'Akademik', 'priority' => 'normal', 'confidentiality' => 'biasa', 'recipient_ids' => $ids, 'intent' => 'send', 'idempotency_key' => (string) Str::uuid()];
    }

    public function test_sends_directly_to_multiple_recipients_once_when_retried(): void
    {
        $sender = User::factory()->create()->assignRole('User');
        $first = User::factory()->create()->assignRole('User');
        $second = User::factory()->create()->assignRole('User');
        $payload = $this->payload([$first->id, $second->id]);
        $this->actingAs($sender)->post('/letters', $payload)->assertRedirect();
        $this->post('/letters', $payload)->assertRedirect();
        $this->assertDatabaseCount('letters', 1);
        $this->assertDatabaseCount('letter_deliveries', 1);
        $this->assertDatabaseCount('letter_recipients', 2);
        $this->assertDatabaseCount('notifications', 2);
        $this->assertDatabaseCount('outbox_events', 2);
        $this->assertDatabaseHas('letters', ['status' => 'sent', 'created_by' => $sender->id]);
        $this->actingAs($first)->get('/letters/inbox')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Mail')->has('letters.data', 1)->where('letters.data.0.subject', 'Rapat koordinasi fakultas'));
    }

    public function test_draft_remains_private_and_can_be_sent_after_editing(): void
    {
        $sender = User::factory()->create()->assignRole('User');
        $recipient = User::factory()->create()->assignRole('User');
        $payload = [...$this->payload([$recipient->id]), 'intent' => 'draft'];
        $this->actingAs($sender)->post('/letters', $payload)->assertRedirect();
        $letter = Letter::firstOrFail();
        $this->assertDatabaseCount('letter_recipients', 0);
        $this->actingAs($recipient)->get('/letters/'.$letter->uuid)->assertForbidden();
        $this->actingAs($sender)->post('/letters/'.$letter->uuid, [...$payload, 'intent' => 'send', 'subject' => 'Perihal diperbarui'])->assertRedirect();
        $this->assertDatabaseHas('letters', ['id' => $letter->id, 'status' => 'sent', 'subject' => 'Perihal diperbarui']);
        $this->actingAs($recipient)->get('/letters/'.$letter->uuid)->assertOk();
    }

    public function test_read_receipts_and_personal_archives_are_independent(): void
    {
        $this->freezeTime();
        $sender = User::factory()->create()->assignRole('User');
        $first = User::factory()->create()->assignRole('User');
        $second = User::factory()->create()->assignRole('User');
        $this->actingAs($sender)->post('/letters', $this->payload([$first->id, $second->id]));
        $letter = Letter::firstOrFail();
        $this->actingAs($first)->post('/letters/'.$letter->uuid.'/read')->assertRedirect();
        $this->assertDatabaseHas('letter_recipients', ['user_id' => $second->id, 'read_at' => null]);
        $this->assertNotNull(LetterRecipient::where('user_id', $first->id)->firstOrFail()->read_at);
        $this->post('/letters/'.$letter->uuid.'/mailbox', ['action' => 'archive'])->assertRedirect();
        $this->assertDatabaseHas('letter_mailboxes', ['letter_id' => $letter->id, 'user_id' => $second->id, 'archived_at' => null]);
        $this->get('/letters/inbox')->assertInertia(fn (Assert $page) => $page->has('letters.data', 0));
        $this->actingAs($second)->get('/letters/inbox')->assertInertia(fn (Assert $page) => $page->has('letters.data', 1));
    }

    public function test_rejects_missing_recipient_and_empty_content_without_sending(): void
    {
        $sender = User::factory()->create()->assignRole('User');
        $this->actingAs($sender)->post('/letters', [...$this->payload([]), 'body' => ''])->assertSessionHasErrors(['recipient_ids' => 'Pilih minimal satu penerima.', 'body' => 'Isi pengantar atau lampiran wajib diisi.']);
        $this->assertDatabaseCount('letters', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_sent_letter_cannot_be_edited_even_by_sender(): void
    {
        $sender = User::factory()->create()->assignRole('User');
        $recipient = User::factory()->create();
        $payload = $this->payload([$recipient->id]);
        $this->actingAs($sender)->post('/letters', $payload);
        $letter = Letter::firstOrFail();
        $this->post('/letters/'.$letter->uuid, [...$payload, 'subject' => 'Diubah tanpa izin'])->assertForbidden();
        $this->assertDatabaseHas('letters', ['id' => $letter->id, 'subject' => 'Rapat koordinasi fakultas']);
    }

    public function test_reply_creates_a_new_letter_linked_to_original(): void
    {
        $sender = User::factory()->create()->assignRole('User');
        $recipient = User::factory()->create()->assignRole('User');
        $this->actingAs($sender)->post('/letters', $this->payload([$recipient->id]));
        $original = Letter::firstOrFail();
        $this->actingAs($recipient)->post('/letters', [...$this->payload([$sender->id]), 'reply_to_uuid' => $original->uuid, 'subject' => 'Re: Rapat koordinasi fakultas'])->assertRedirect();
        $this->assertDatabaseHas('letters', ['reply_to_id' => $original->id, 'created_by' => $recipient->id]);
        $this->assertDatabaseCount('letters', 2);
    }

    public function test_rejects_inactive_recipients_and_duplicate_targets(): void
    {
        $sender = User::factory()->create()->assignRole('User');
        $inactive = User::factory()->create(['active' => false]);
        $this->actingAs($sender)->post('/letters', $this->payload([$inactive->id]))->assertSessionHasErrors(['recipient_ids.0']);
        $recipient = User::factory()->create();
        $this->post('/letters', $this->payload([$recipient->id, $recipient->id]))->assertSessionHasErrors(['recipient_ids.0']);
        $this->assertDatabaseCount('letters', 0);
    }
}
