<?php

namespace Tests\Feature;

use App\Models\BlotterCase;
use App\Models\Resident;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlotterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function officer(string $role = 'lupon'): User
    {
        return User::factory()->create(['role' => $role, 'is_active' => true]);
    }

    private function docket(array $overrides = []): BlotterCase
    {
        $this->actingAs($this->officer())->post(route('staff.blotter.store'), array_merge([
            'subject' => 'Noise complaint at Purok 2',
            'complaint_details' => 'Respondent repeatedly played loud music past midnight despite requests.',
            'incident_at' => now()->subDay()->format('Y-m-d H:i:s'),
            'incident_location' => 'Purok 2, Barangay Sample',
            'complainant_name' => 'Maria Dela Cruz',
            'respondent_name' => 'Juan Bautista',
            'hearing_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
            'hearing_location' => 'Barangay Hall',
            'hearing_purpose' => 'First mediation hearing',
        ], $overrides))->assertRedirect();

        return BlotterCase::latest('id')->firstOrFail();
    }

    public function test_lupon_can_docket_a_case_with_parties_and_a_hearing(): void
    {
        $resident = Resident::create([
            'first_name' => 'Maria', 'last_name' => 'Dela Cruz', 'sex' => 'female',
            'date_of_birth' => '1985-04-12', 'civil_status' => 'Married',
            'nationality' => 'Filipino', 'residency_status' => 'active',
        ]);

        $case = $this->docket(['complainant_resident_id' => $resident->id]);

        $this->assertStringStartsWith('KP-', $case->case_number);
        $this->assertSame('filed', $case->status);
        $this->assertSame(2, $case->parties()->count());
        $this->assertSame($resident->id, $case->complainants()->firstOrFail()->resident_id);
        $this->assertSame(1, $case->hearings()->count());
        $this->assertStringNotContainsString('loud music', (string) $case->getRawOriginal('complaint_details'));
        $this->assertDatabaseHas('case_status_logs', ['blotter_case_id' => $case->id, 'to_status' => 'filed']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'blotter_case_created', 'blotter_case_id' => $case->id]);
    }

    public function test_blotter_is_restricted_to_authorized_roles(): void
    {
        foreach (['clerk', 'treasurer', 'staff'] as $role) {
            $user = $this->officer($role);
            $this->actingAs($user)->get(route('staff.blotter.index'))->assertForbidden();
            $this->actingAs($user)->get(route('staff.blotter.create'))->assertForbidden();
            $this->actingAs($user)->post(route('staff.blotter.store'), [])->assertForbidden();
        }

        $this->actingAs($this->officer('admin'))->get(route('staff.blotter.index'))->assertOk();
        $this->actingAs($this->officer('secretary'))->get(route('staff.blotter.index'))->assertOk();
        $this->actingAs($this->officer('secretary'))->get(route('staff.blotter.create'))->assertOk();
    }

    public function test_settlement_closes_the_case_and_cannot_be_recorded_twice(): void
    {
        $case = $this->docket();

        $this->actingAs($this->officer())->post(route('staff.blotter.settlement', $case), [
            'settled_at' => now()->toDateString(),
            'terms' => 'Respondent shall keep the volume low after 10 PM and pay PHP 500 in damages.',
        ])->assertSessionHasNoErrors();

        $case->refresh();
        $this->assertSame('settled', $case->status);
        $this->assertNotNull($case->settled_at);
        $this->assertNotNull($case->settlement);
        $this->assertStringNotContainsString('volume', (string) $case->settlement->getRawOriginal('terms'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'blotter_settlement_recorded', 'blotter_case_id' => $case->id]);

        $this->actingAs($this->officer())->post(route('staff.blotter.settlement', $case), [
            'settled_at' => now()->toDateString(),
            'terms' => 'A second, conflicting settlement that must not be stored.',
        ])->assertStatus(422);
    }

    public function test_settlement_cannot_be_recorded_on_a_closed_case(): void
    {
        $case = $this->docket();
        $case->update(['status' => 'dismissed']);

        $this->actingAs($this->officer())->post(route('staff.blotter.settlement', $case), [
            'settled_at' => now()->toDateString(),
            'terms' => 'Attempt to settle a dismissed case.',
        ])->assertStatus(422);

        $this->assertNull($case->fresh()->settlement);
    }

    public function test_status_flow_rejects_invalid_transitions_and_requires_reasons(): void
    {
        $case = $this->docket();
        $officer = $this->officer();

        // Settling through the status form is refused; the settlement record is required.
        $this->actingAs($officer)->post(route('staff.blotter.status', $case), ['status' => 'settled'])
            ->assertSessionHasErrors('status');

        // Closing actions need a written reason.
        $this->actingAs($officer)->post(route('staff.blotter.status', $case), ['status' => 'dismissed'])
            ->assertSessionHasErrors('note');

        $this->actingAs($officer)->post(route('staff.blotter.status', $case), [
            'status' => 'dismissed',
            'note' => 'Complainant withdrew the complaint.',
        ])->assertSessionHasNoErrors();

        // Closed cases cannot move again.
        $this->actingAs($officer)->post(route('staff.blotter.status', $case->fresh()), ['status' => 'mediation'])
            ->assertStatus(422);
    }

    public function test_hearings_can_be_scheduled_and_recorded(): void
    {
        $case = $this->docket();
        $officer = $this->officer();

        $this->actingAs($officer)->post(route('staff.blotter.hearings.store', $case), [
            'scheduled_at' => now()->addWeek()->format('Y-m-d H:i:s'),
            'location' => 'Barangay Hall',
            'purpose' => 'Second mediation hearing',
            'mediator_id' => $officer->id,
        ])->assertSessionHasNoErrors();

        $hearing = $case->fresh()->hearings()->latest('id')->firstOrFail();
        $this->assertSame('scheduled', $hearing->status);

        $this->actingAs($officer)->patch(route('staff.blotter.hearings.update', [$case, $hearing]), [
            'status' => 'held',
            'minutes' => 'Both parties appeared; mediation continues next week.',
        ])->assertSessionHasNoErrors();

        $hearing->refresh();
        $this->assertSame('held', $hearing->status);
        $this->assertSame('Both parties appeared; mediation continues next week.', $hearing->minutes);
        $this->assertStringNotContainsString('Both parties', (string) $hearing->getRawOriginal('minutes'));
    }

    public function test_summons_prints_for_a_party_and_is_audited(): void
    {
        $case = $this->docket();
        $party = $case->parties()->where('role', 'respondent')->firstOrFail();

        $this->actingAs($this->officer())
            ->get(route('staff.blotter.summons', [$case, $party]))
            ->assertOk()
            ->assertSee('SUMMONS')
            ->assertSee('Juan Bautista')
            ->assertSee('Barangay Hall')
            ->assertSee($case->case_number);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'blotter_summons_printed',
            'blotter_case_id' => $case->id,
        ]);
    }

    public function test_a_party_from_another_case_cannot_be_summoned_through_the_wrong_case(): void
    {
        $first = $this->docket(['subject' => 'First complaint']);
        $second = $this->docket(['subject' => 'Second complaint']);
        $foreignParty = $second->parties()->firstOrFail();

        $this->actingAs($this->officer())
            ->get(route('staff.blotter.summons', [$first, $foreignParty]))
            ->assertNotFound();
    }

    public function test_case_search_matches_a_party_name(): void
    {
        $this->docket(['respondent_name' => 'Unique Respondent Name']);

        $this->actingAs($this->officer())
            ->get(route('staff.blotter.index', ['q' => 'Unique Respondent']))
            ->assertOk()
            ->assertSee('Noise complaint at Purok 2');
    }
}
