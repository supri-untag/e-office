<?php

namespace Tests\Feature;

use App\Models\LetterRegistration;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class OfficerRegistrationTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected $seed = true;

    private function payload(string $key): array
    {
        return ['idempotency_key' => $key, 'subject' => 'Undangan dari pengadilan', 'external_sender' => 'Pengadilan Negeri', 'number' => '123/PN/XII/2026', 'letter_date' => '2026-12-16', 'received_at' => '2026-12-16T10:00', 'priority' => 'normal', 'confidentiality' => 'biasa', 'attachments' => [UploadedFile::fake()->createWithContent('surat.pdf', "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n%%EOF")]];
    }

    public function test_assigns_unique_unit_agendas_and_distributes_original_document_idempotently(): void
    {
        Storage::fake('local');
        $unit = Unit::where('code', 'FH')->firstOrFail();
        $officer = User::factory()->create(['unit_id' => $unit->id])->assignRole('Officer');
        $recipient = User::factory()->create()->assignRole('Pimpinan');
        $key = (string) Str::uuid();
        $this->actingAs($officer)->post('/officer/registrations', $this->payload($key))->assertRedirect();
        $this->post('/officer/registrations', $this->payload($key))->assertRedirect();
        $this->post('/officer/registrations', $this->payload((string) Str::uuid()))->assertRedirect();
        $this->assertDatabaseHas('letter_registrations', ['agenda_number' => '0001/FH/2026']);
        $this->assertDatabaseHas('letter_registrations', ['agenda_number' => '0002/FH/2026']);
        $this->assertDatabaseCount('letter_attachments', 2);
        $registration = LetterRegistration::firstOrFail();
        $distribution = ['recipient_ids' => [$recipient->id], 'idempotency_key' => (string) Str::uuid()];
        $this->post('/officer/registrations/'.$registration->id.'/distribute', $distribution)->assertRedirect();
        $this->post('/officer/registrations/'.$registration->id.'/distribute', $distribution)->assertRedirect();
        $this->assertDatabaseCount('letter_deliveries', 1);
        $this->assertDatabaseCount('letter_recipients', 1);
        $this->assertDatabaseCount('letter_attachments', 2);
        $this->assertDatabaseCount('dispositions', 0);
        $attachment = $registration->letter->attachments()->firstOrFail();
        $this->actingAs($recipient)->get('/attachments/'.$attachment->uuid)->assertOk()->assertDownload('surat.pdf');
        Storage::disk('local')->assertExists($attachment->storage_key);
    }

    public function test_officer_from_another_unit_cannot_distribute_registered_letter(): void
    {
        Storage::fake('local');
        $unit = Unit::where('code', 'FH')->firstOrFail();
        $otherUnit = Unit::create(['name' => 'Unit lain', 'code' => 'LAIN']);
        $officer = User::factory()->create(['unit_id' => $unit->id])->assignRole('Officer');
        $outsider = User::factory()->create(['unit_id' => $otherUnit->id])->assignRole('Officer');
        $this->actingAs($officer)->post('/officer/registrations', $this->payload((string) Str::uuid()));
        $registration = LetterRegistration::firstOrFail();
        $this->actingAs($outsider)->get('/letters/'.$registration->letter->uuid)->assertForbidden();
        $this->post('/officer/registrations/'.$registration->id.'/distribute', ['recipient_ids' => [$outsider->id], 'idempotency_key' => (string) Str::uuid()])->assertForbidden();
        $this->assertDatabaseCount('letter_recipients', 0);
    }
}
