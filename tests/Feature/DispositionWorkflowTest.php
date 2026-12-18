<?php

namespace Tests\Feature;

use App\Models\Disposition;
use App\Models\DispositionAction;
use App\Models\DispositionRecipient;
use App\Models\Letter;
use App\Models\User;
use App\Services\LetterService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DispositionWorkflowTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected $seed = true;

    private function letter(User $leader, User $recipient): Letter
    {
        return app(LetterService::class)->save($leader, ['intent' => 'send', 'subject' => 'Telaah kerja sama', 'body' => 'Mohon ditelaah.', 'category' => 'Umum', 'priority' => 'normal', 'confidentiality' => 'biasa', 'recipient_ids' => [$recipient->id], 'idempotency_key' => (string) Str::uuid()]);
    }

    private function payload(User $recipient): array
    {
        return ['idempotency_key' => (string) Str::uuid(), 'instruction' => 'Mohon diproses.', 'recipients' => [['user_id' => $recipient->id, 'actions' => [DispositionAction::where('code', 'DSP-01')->firstOrFail()->id], 'instruction' => 'Laporkan hasil telaah.']]];
    }

    public function test_receiver_reports_results_and_issuer_reviews_revision_before_completion(): void
    {
        $leader = User::factory()->create()->assignRole('Pimpinan');
        $recipient = User::factory()->create()->assignRole('User');
        $letter = $this->letter($leader, $recipient);
        $payload = $this->payload($recipient);
        $this->actingAs($leader)->post('/letters/'.$letter->uuid.'/dispositions', $payload)->assertRedirect();
        $this->post('/letters/'.$letter->uuid.'/dispositions', $payload)->assertRedirect();
        $this->assertDatabaseCount('dispositions', 1);
        $assignment = DispositionRecipient::firstOrFail();
        $url = '/disposition-recipients/'.$assignment->id.'/response';
        $this->actingAs($recipient)->post($url, ['action' => 'submit', 'body' => 'Terlalu cepat'])->assertSessionHasErrors('action');
        $this->post($url, ['action' => 'start'])->assertRedirect();
        $this->post($url, ['action' => 'submit', 'body' => 'Hasil telaah pertama'])->assertRedirect();
        $this->actingAs($leader)->post($url, ['action' => 'revise', 'body' => 'Tambahkan dasar hukum.'])->assertRedirect();
        $this->actingAs($recipient)->post($url, ['action' => 'start']);
        $this->post($url, ['action' => 'submit', 'body' => 'Hasil lengkap dengan dasar hukum.'])->assertRedirect();
        $this->actingAs($leader)->post($url, ['action' => 'approve'])->assertRedirect();
        $this->assertDatabaseHas('disposition_recipients', ['id' => $assignment->id, 'status' => 'completed']);
        $this->assertDatabaseCount('disposition_responses', 2);
        $this->assertDatabaseHas('disposition_responses', ['body' => 'Hasil telaah pertama', 'review_status' => 'revision', 'review_note' => 'Tambahkan dasar hukum.']);
        $this->get('/dispositions/'.$assignment->disposition->uuid.'/print')->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_other_action_requires_an_instruction_and_writes_nothing_on_failure(): void
    {
        $leader = User::factory()->create()->assignRole('Pimpinan');
        $recipient = User::factory()->create()->assignRole('User');
        $letter = $this->letter($leader, $recipient);
        $this->actingAs($leader)->post('/letters/'.$letter->uuid.'/dispositions', ['idempotency_key' => (string) Str::uuid(), 'recipients' => [['user_id' => $recipient->id, 'actions' => [DispositionAction::where('code', 'DSP-09')->firstOrFail()->id]]]])->assertSessionHasErrors(['recipients.0.instruction' => 'Instruksi wajib diisi untuk tindakan Lainnya.']);
        $this->assertDatabaseCount('dispositions', 0);
    }

    public function test_delegation_rejects_cycles_and_keeps_parent_task_open(): void
    {
        $leader = User::factory()->create()->assignRole('Pimpinan');
        $delegate = User::factory()->create()->assignRole('Pimpinan');
        $third = User::factory()->create()->assignRole('User');
        $letter = $this->letter($leader, $delegate);
        $this->actingAs($leader)->post('/letters/'.$letter->uuid.'/dispositions', $this->payload($delegate));
        $parent = DispositionRecipient::firstOrFail();
        $this->actingAs($delegate)->post('/letters/'.$letter->uuid.'/dispositions', [...$this->payload($leader), 'parent_recipient_id' => $parent->id])->assertSessionHasErrors('recipients');
        $this->post('/letters/'.$letter->uuid.'/dispositions', [...$this->payload($third), 'parent_recipient_id' => $parent->id])->assertRedirect();
        $this->assertDatabaseHas('dispositions', ['parent_recipient_id' => $parent->id, 'depth' => 2]);
        $this->assertDatabaseHas('disposition_recipients', ['id' => $parent->id, 'status' => 'pending']);
    }

    public function test_forwarded_user_cannot_read_prior_disposition_or_its_report(): void
    {
        $leader = User::factory()->create()->assignRole('Pimpinan');
        $recipient = User::factory()->create()->assignRole('User');
        $outsider = User::factory()->create()->assignRole('User');
        $letter = $this->letter($leader, $recipient);
        $this->actingAs($leader)->post('/letters/'.$letter->uuid.'/dispositions', $this->payload($recipient));
        $disposition = Disposition::firstOrFail();
        $this->actingAs($recipient)->post('/letters/'.$letter->uuid.'/forward', ['recipient_ids' => [$outsider->id], 'idempotency_key' => (string) Str::uuid()])->assertRedirect();
        $this->actingAs($outsider)->get('/letters/'.$letter->uuid)->assertOk()->assertInertia(fn (Assert $page) => $page->has('selected.dispositions', 0));
        $this->get('/dispositions/'.$disposition->uuid.'/print')->assertForbidden();
        $assignment = DispositionRecipient::firstOrFail();
        $this->post('/disposition-recipients/'.$assignment->id.'/response', ['action' => 'start'])->assertForbidden();
    }

    public function test_coparticipant_cannot_download_another_recipients_private_report_attachment(): void
    {
        Storage::fake('local');
        $leader = User::factory()->create()->assignRole('Pimpinan');
        $first = User::factory()->create()->assignRole('User');
        $second = User::factory()->create()->assignRole('User');
        $letter = $this->letter($leader, $first);
        $payload = $this->payload($first);
        $payload['recipients'][] = $this->payload($second)['recipients'][0];
        $this->actingAs($leader)->post('/letters/'.$letter->uuid.'/dispositions', $payload)->assertRedirect();
        $assignment = DispositionRecipient::where('user_id', $first->id)->firstOrFail();
        $url = '/disposition-recipients/'.$assignment->id.'/response';
        $this->actingAs($first)->post($url, ['action' => 'start']);
        $this->post($url, ['action' => 'submit', 'body' => 'Laporan khusus penerima pertama.', 'attachments' => [UploadedFile::fake()->createWithContent('hasil.pdf', "%PDF-1.4\n%%EOF")]])->assertRedirect();
        $attachment = $assignment->responses()->firstOrFail()->attachments()->firstOrFail();
        $this->actingAs($second)->get('/attachments/'.$attachment->uuid)->assertForbidden();
        $this->actingAs($leader)->get('/attachments/'.$attachment->uuid)->assertOk()->assertDownload('hasil.pdf');
        Storage::disk('local')->assertExists($attachment->storage_key);
    }
}
