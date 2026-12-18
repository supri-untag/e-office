<?php

namespace Tests\Feature;

use App\Models\Letter;
use App\Models\LetterCategory;
use App\Models\LetterRegistration;
use App\Models\Position;
use App\Models\PositionAssignment;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OfficeManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected $seed = true;

    public function test_administrator_creates_user_and_role_without_receiving_their_letters(): void
    {
        $admin = User::factory()->create()->assignRole('Administrator');
        $role = Role::where('name', 'Officer')->firstOrFail();
        $unit = Unit::where('code', 'FH')->firstOrFail();
        $this->actingAs($admin)->post('/admin/users', ['name' => 'Petugas baru', 'email' => 'petugas@example.test', 'password' => 'KataSandiUji12345', 'password_confirmation' => 'KataSandiUji12345', 'unit_id' => $unit->id, 'active' => true, 'role_ids' => [$role->id]])->assertRedirect();
        $newUser = User::where('email', 'petugas@example.test')->firstOrFail();
        $this->assertTrue($newUser->hasRole('Officer'));
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $admin->id, 'action' => 'Master users diperbarui']);
        $this->assertDatabaseHas('users', ['id' => $newUser->id, 'unit_id' => $unit->id, 'active' => true]);
        $this->get('/admin/users')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Masters')->has('records.data', 2));
    }

    public function test_disabled_categories_are_removed_from_compose_and_rejected_on_send(): void
    {
        $admin = User::factory()->create()->assignRole('Administrator');
        $category = LetterCategory::where('name', 'Akademik')->firstOrFail();
        $this->actingAs($admin)->post('/admin/categories', ['id' => $category->id, 'name' => $category->name, 'active' => false, 'sort' => 1])->assertRedirect();
        $this->get('/letters/inbox')->assertOk()->assertInertia(fn (Assert $page) => $page->has('categories', 5));
        $this->post('/letters', ['subject' => 'Kategori dinonaktifkan', 'category' => 'Akademik', 'priority' => 'normal', 'confidentiality' => 'biasa', 'intent' => 'draft', 'idempotency_key' => (string) Str::uuid()])->assertSessionHasErrors('category');
        $this->assertDatabaseCount('letters', 0);
    }

    public function test_position_resolves_to_current_holder_and_preserves_job_snapshot(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 16)->startOfDay());
        $sender = User::factory()->create()->assignRole('User');
        $holder = User::factory()->create()->assignRole('Pimpinan');
        $position = Position::where('name', 'Dekan')->firstOrFail();
        PositionAssignment::create(['position_id' => $position->id, 'user_id' => $holder->id, 'start_at' => '2026-01-01']);
        $this->actingAs($sender)->post('/letters', ['subject' => 'Tujuan jabatan', 'body' => 'Untuk dekan.', 'category' => 'Umum', 'priority' => 'normal', 'confidentiality' => 'biasa', 'intent' => 'send', 'position_ids' => [$position->id], 'idempotency_key' => (string) Str::uuid()])->assertRedirect();
        $recipient = Letter::firstOrFail()->recipients()->firstOrFail();
        $this->assertSame($holder->id, $recipient->user_id);
        $this->assertSame('Dekan', $recipient->recipient_snapshot['position']);
        $this->assertDatabaseCount('letter_recipients', 1);
    }

    public function test_recipient_directory_includes_only_current_active_positions_and_their_units(): void
    {
        $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 17)->setTime(0, 30));
        $unit = Unit::where('code', 'FH')->firstOrFail();
        $user = User::factory()->create(['unit_id' => $unit->id])->assignRole('User');
        User::factory()->create(['active' => false]);
        $dean = Position::where('name', 'Dekan')->firstOrFail();
        $deputy = Position::where('name', 'Wakil Dekan I')->firstOrFail();
        PositionAssignment::create(['position_id' => $dean->id, 'user_id' => $user->id, 'start_at' => '2026-12-17', 'end_at' => '2026-12-17']);
        PositionAssignment::create(['position_id' => $deputy->id, 'user_id' => $user->id, 'start_at' => '2026-12-16']);
        $future = Position::where('name', 'Wakil Dekan II')->firstOrFail();
        PositionAssignment::create(['position_id' => $future->id, 'user_id' => $user->id, 'start_at' => '2026-12-18']);
        $expired = Position::where('name', 'Wakil Dekan III')->firstOrFail();
        PositionAssignment::create(['position_id' => $expired->id, 'user_id' => $user->id, 'start_at' => '2026-01-01', 'end_at' => '2026-12-16']);
        $inactive = Position::where('name', 'Wakil Dekan IV')->firstOrFail();
        $inactive->update(['active' => false]);
        PositionAssignment::create(['position_id' => $inactive->id, 'user_id' => $user->id, 'start_at' => '2026-12-17']);

        $this->actingAs($user)->get('/letters/inbox')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('directory', 1)
            ->where('directory.0.id', $user->id)
            ->where('directory.0.unit.name', 'Fakultas Hukum')
            ->where('directory.0.positions', [
                ['id' => $dean->id, 'name' => 'Dekan', 'unit_id' => $unit->id, 'unit' => ['id' => $unit->id, 'name' => 'Fakultas Hukum']],
                ['id' => $deputy->id, 'name' => 'Wakil Dekan I', 'unit_id' => $unit->id, 'unit' => ['id' => $unit->id, 'name' => 'Fakultas Hukum']],
            ])
            ->missing('directory.0.assignments')
            ->missing('directory.0.password'));
    }

    public function test_selecting_a_name_preserves_the_linked_position_without_requiring_a_position_target(): void
    {
        $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 17)->startOfDay());
        $unit = Unit::where('code', 'FH')->firstOrFail();
        $sender = User::factory()->create()->assignRole('User');
        $recipient = User::factory()->create(['unit_id' => $unit->id])->assignRole('Pimpinan');
        $position = Position::where('name', 'Dekan')->firstOrFail();
        PositionAssignment::create(['position_id' => $position->id, 'user_id' => $recipient->id, 'start_at' => '2026-12-17']);

        $this->actingAs($sender)->post('/letters', ['subject' => 'Untuk pemegang jabatan', 'body' => 'Untuk dekan.', 'category' => 'Umum', 'priority' => 'normal', 'confidentiality' => 'biasa', 'intent' => 'send', 'recipient_ids' => [$recipient->id], 'idempotency_key' => (string) Str::uuid()])->assertRedirect()->assertSessionHasNoErrors();

        $delivery = Letter::firstOrFail()->recipients()->firstOrFail();
        $this->assertSame($recipient->id, $delivery->user_id);
        $this->assertSame('Dekan', $delivery->recipient_snapshot['position']);
        $this->assertSame('Fakultas Hukum', $delivery->recipient_snapshot['unit']);
        $this->assertDatabaseCount('letter_recipients', 1);
    }

    public function test_revoking_letter_view_permission_also_removes_search_and_direct_access(): void
    {
        $user = User::factory()->create()->assignRole('User');
        $letter = Letter::factory()->for($user, 'creator')->create();
        $user->removeRole('User');
        $this->actingAs($user)->get('/letters/'.$letter->uuid)->assertForbidden();
        $this->get('/letters/inbox')->assertOk()->assertInertia(fn (Assert $page) => $page->has('letters.data', 0)->where('counts.drafts', 0));
    }

    public function test_report_counts_only_registrations_in_officers_unit(): void
    {
        $unit = Unit::where('code', 'FH')->firstOrFail();
        $otherUnit = Unit::create(['name' => 'Unit lain', 'code' => 'OTHER']);
        $officer = User::factory()->create(['unit_id' => $unit->id])->assignRole('Officer');
        foreach ([$unit, $otherUnit] as $registrationUnit) {
            $letter = Letter::factory()->for($officer, 'creator')->sent()->create();
            LetterRegistration::create(['letter_id' => $letter->id, 'unit_id' => $registrationUnit->id, 'registered_by' => $officer->id, 'register_type' => 'masuk', 'year' => 2026, 'sequence' => 1, 'agenda_number' => '0001/'.$registrationUnit->code.'/2026', 'received_at' => '2026-12-16 03:00:00']);
        }
        $this->actingAs($officer)->get('/officer/reports?year=2026')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Reports')->where('total', 1)->where('pending', 1)->where('months.11.registered', 1));
    }
}
