<?php

namespace Tests\Feature;

use App\Models\DocumentRequest;
use App\Models\DocumentType;
use App\Models\OfficialReceipt;
use App\Models\Payment;
use App\Models\ReceiptSeries;
use App\Models\Resident;
use App\Models\ServiceFee;
use App\Models\User;
use App\Support\Treasury;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TreasuryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function actor(string $role): User
    {
        return User::factory()->create(['role' => $role, 'is_active' => true]);
    }

    private function type(): DocumentType
    {
        return DocumentType::where('is_printable', true)->orderBy('sort_order')->firstOrFail();
    }

    private function makeRequest(?Resident $resident = null, array $overrides = []): DocumentRequest
    {
        return DocumentRequest::create(array_merge([
            'reference' => 'BRG-TEST-'.uniqid(),
            'tracking_token_hash' => hash('sha256', 'token'),
            'document_type_id' => $this->type()->id,
            'resident_id' => $resident?->id,
            'source' => 'walk_in',
            'personal_data' => ['first_name' => 'Ana', 'last_name' => 'Reyes', 'address' => 'Purok 2', 'purpose' => 'Employment'],
            'privacy_accepted_at' => now(),
            'status' => 'approved',
            'approved_at' => now(),
        ], $overrides));
    }

    private function resident(array $overrides = []): Resident
    {
        return Resident::create(array_merge([
            'first_name' => 'Ana',
            'last_name' => 'Reyes',
            'sex' => 'female',
            'date_of_birth' => '1950-02-03',
            'civil_status' => 'Single',
            'nationality' => 'Filipino',
            'address' => 'Purok 2',
            'residency_status' => 'active',
            'data_privacy_consent_at' => now(),
            'consent_source' => 'walk_in',
        ], $overrides));
    }

    private function series(string $code = 'A', int $next = 1): ReceiptSeries
    {
        return ReceiptSeries::create(['code' => $code, 'name' => 'Test series', 'next_number' => $next, 'is_active' => true]);
    }

    private function fee(float $amount, ?string $date = null): ServiceFee
    {
        return ServiceFee::create([
            'document_type_id' => $this->type()->id,
            'amount' => $amount,
            'effective_from' => $date ?? today()->toDateString(),
        ]);
    }

    public function test_treasury_pages_are_limited_to_treasury_roles(): void
    {
        $this->actingAs($this->actor('clerk'))->get(route('staff.treasury.index'))->assertForbidden();
        $this->actingAs($this->actor('treasurer'))->get(route('staff.treasury.index'))->assertOk()->assertSee('Treasury');
        $this->actingAs($this->actor('treasurer'))->get(route('staff.treasury.fees'))->assertOk();
        $this->actingAs($this->actor('clerk'))->get(route('staff.treasury.fees'))->assertForbidden();
    }

    public function test_fee_schedule_uses_the_latest_effective_amount(): void
    {
        $type = $this->type();

        $this->fee(50);
        $this->assertSame(50.0, Treasury::feeFor($type));
        $this->assertNull(Treasury::feeFor($type, today()->subYear()), 'No fee existed a year before the first effective date.');

        $this->fee(75, today()->addDay()->toDateString());
        $this->assertSame(50.0, Treasury::feeFor($type));
        $this->assertSame(75.0, Treasury::feeFor($type, today()->addDay()));

        // An older effective date does not override the fee already in force today.
        $this->fee(60, today()->subDay()->toDateString());
        $this->assertSame(50.0, Treasury::feeFor($type));
        $this->assertSame(60.0, Treasury::feeFor($type, today()->subDay()), 'On that earlier date the older fee was in force.');

        $this->actingAs($this->actor('treasurer'))
            ->post(route('staff.treasury.fees.store'), [
                'document_type_id' => $type->id,
                'amount' => 80,
                'effective_from' => today()->toDateString(),
                'notes' => 'Ordinance 2026-01',
            ])
            ->assertRedirect();

        $this->assertSame(80.0, Treasury::feeFor($type));
        $this->assertDatabaseHas('audit_logs', ['action' => 'service_fee_set']);
    }

    public function test_payments_issue_sequential_official_receipts_until_the_balance_is_settled(): void
    {
        $this->fee(100);
        $this->series('A', 1);
        $request = $this->makeRequest();
        $treasurer = $this->actor('treasurer');

        $this->actingAs($treasurer)
            ->post(route('staff.treasury.payments.store', $request), [
                'amount_paid' => 60,
                'method' => 'cash',
            ])
            ->assertRedirect();

        $first = OfficialReceipt::orderBy('id')->firstOrFail();
        $this->assertSame('A-000001', $first->receipt_number);
        $this->assertSame('60.00', $first->amount);
        $this->assertSame(40.0, Treasury::balance($request->fresh()));

        $this->actingAs($treasurer)
            ->post(route('staff.treasury.payments.store', $request), [
                'amount_paid' => 40,
                'method' => 'gcash',
                'reference' => 'GC-12345',
            ])
            ->assertRedirect();

        $this->assertSame('A-000002', OfficialReceipt::orderByDesc('id')->firstOrFail()->receipt_number);
        $this->assertSame(0.0, Treasury::balance($request->fresh()));

        $this->actingAs($treasurer)
            ->post(route('staff.treasury.payments.store', $request), ['amount_paid' => 10, 'method' => 'cash'])
            ->assertStatus(422);

        $this->actingAs($treasurer)
            ->get(route('staff.requests.show', $request))
            ->assertOk()
            ->assertSee('A-000001')
            ->assertSee('A-000002')
            ->assertSee('Fully settled');

        $this->assertDatabaseHas('audit_logs', ['action' => 'payment_recorded']);
    }

    public function test_approval_freezes_the_assessed_fee_against_later_schedule_changes(): void
    {
        $this->fee(100);
        $this->series();
        $treasurer = $this->actor('treasurer');
        $request = $this->makeRequest(null, ['status' => 'under_review', 'approved_at' => null]);

        $this->assertNull($request->assessed_fee);

        $this->actingAs($this->actor('secretary'))
            ->post(route('staff.requests.status', $request), ['status' => 'approved', 'verified_requirements' => 1])
            ->assertRedirect();

        $this->assertSame('approved', $request->fresh()->status);
        $this->assertSame('100.00', $request->fresh()->assessed_fee);

        // The ordinance raises the price after approval; the request keeps its own amount.
        $this->actingAs($treasurer)
            ->post(route('staff.treasury.fees.store'), [
                'document_type_id' => $this->type()->id,
                'amount' => 150,
                'effective_from' => today()->toDateString(),
            ])
            ->assertRedirect();

        $this->assertSame(150.0, Treasury::feeFor($this->type()));
        $this->assertSame(100.0, Treasury::balance($request->fresh()));

        $this->actingAs($treasurer)
            ->post(route('staff.treasury.payments.store', $request), ['amount_paid' => 80, 'method' => 'cash'])
            ->assertRedirect();

        $this->assertSame(20.0, Treasury::balance($request->fresh()));
        $this->assertSame('100.00', Payment::firstOrFail()->assessed_amount);

        // The snapshot, not the new schedule, caps what may be collected.
        $this->actingAs($treasurer)
            ->post(route('staff.treasury.payments.store', $request), ['amount_paid' => 100, 'method' => 'cash'])
            ->assertStatus(422);
    }

    public function test_first_collection_freezes_the_fee_when_none_was_set_at_approval(): void
    {
        $this->series();
        $treasurer = $this->actor('treasurer');
        $request = $this->makeRequest();

        $this->assertNull($request->assessed_fee);

        $this->fee(100);

        $this->actingAs($treasurer)
            ->post(route('staff.treasury.payments.store', $request), ['amount_paid' => 40, 'method' => 'cash'])
            ->assertRedirect();

        $this->assertSame('100.00', $request->fresh()->assessed_fee);
        $this->assertSame(60.0, Treasury::balance($request->fresh()));

        $this->actingAs($treasurer)
            ->post(route('staff.treasury.fees.store'), [
                'document_type_id' => $this->type()->id,
                'amount' => 200,
                'effective_from' => today()->toDateString(),
            ]);

        $this->assertSame(60.0, Treasury::balance($request->fresh()));
    }

    public function test_printable_official_receipt_shows_the_collection_and_marks_a_voided_copy(): void
    {
        $this->fee(100);
        $this->series('A', 1);
        $treasurer = $this->actor('treasurer');
        $request = $this->makeRequest();

        $this->actingAs($treasurer)
            ->post(route('staff.treasury.payments.store', $request), [
                'amount_paid' => 100,
                'method' => 'gcash',
                'reference' => 'GC-7788',
            ])
            ->assertRedirect();

        $receipt = OfficialReceipt::firstOrFail();

        $this->actingAs($treasurer)
            ->get(route('staff.treasury.receipts.print', $receipt))
            ->assertOk()
            ->assertSee('Official Receipt')
            ->assertSee('A-000001')
            ->assertSee('Ana Reyes')
            ->assertSee($request->type->name)
            ->assertSee('100.00')
            ->assertSee('GCash')
            ->assertSee($receipt->issued_at->format('F j, Y'))
            ->assertSee($treasurer->name)
            ->assertSee('GC-7788')
            ->assertDontSee('NOT VALID AS AN OFFICIAL RECEIPT');

        $this->actingAs($this->actor('clerk'))
            ->get(route('staff.treasury.receipts.print', $receipt))
            ->assertForbidden();

        $this->actingAs($treasurer)
            ->post(route('staff.treasury.payments.void', $receipt->payment), ['reason' => 'Earmarked to the wrong fund'])
            ->assertRedirect();

        $this->actingAs($treasurer)
            ->get(route('staff.treasury.receipts.print', $receipt->fresh()))
            ->assertOk()
            ->assertSee('VOID')
            ->assertSee('NOT VALID AS AN OFFICIAL RECEIPT')
            ->assertSee('Earmarked to the wrong fund')
            ->assertSee('A-000001');
    }

    public function test_payment_is_refused_without_an_active_receipt_series(): void
    {
        $this->fee(100);
        $request = $this->makeRequest();

        $this->actingAs($this->actor('treasurer'))
            ->post(route('staff.treasury.payments.store', $request), ['amount_paid' => 100, 'method' => 'cash'])
            ->assertStatus(422);

        $this->assertSame(0, Payment::count());
        $this->assertSame(0, OfficialReceipt::count());
    }

    public function test_payment_is_refused_before_approval_or_without_a_configured_fee(): void
    {
        $treasurer = $this->actor('treasurer');
        $this->series();

        $pending = $this->makeRequest(null, ['status' => 'pending', 'approved_at' => null]);

        $this->actingAs($treasurer)
            ->post(route('staff.treasury.payments.store', $pending), ['amount_paid' => 10, 'method' => 'cash'])
            ->assertStatus(422);

        $this->fee(100);

        $this->actingAs($treasurer)
            ->post(route('staff.treasury.payments.store', $pending), ['amount_paid' => 10, 'method' => 'cash'])
            ->assertStatus(422);

        $this->assertSame(0, Payment::count());
    }

    public function test_sector_waivers_come_only_from_the_linked_registry_flags(): void
    {
        $this->fee(100);
        $this->series();
        $treasurer = $this->actor('treasurer');

        $senior = $this->resident(['is_senior_citizen' => true]);
        $request = $this->makeRequest($senior);

        // 20% statutory senior discount, with the remainder collected.
        $this->actingAs($treasurer)
            ->post(route('staff.treasury.payments.store', $request), [
                'amount_paid' => 80,
                'waiver_basis' => 'senior',
                'waiver_reason' => 'RA 9994 senior citizen discount',
                'method' => 'cash',
            ])
            ->assertRedirect();

        $payment = Payment::firstOrFail();
        $this->assertSame('20.00', $payment->waived_amount);
        $this->assertSame(0.0, Treasury::balance($request->fresh()));

        // An unborn basis on a resident without the flag is refused.
        $ordinary = $this->resident(['is_senior_citizen' => false]);
        $second = $this->makeRequest($ordinary);

        $this->actingAs($treasurer)
            ->post(route('staff.treasury.payments.store', $second), [
                'amount_paid' => 80,
                'waiver_basis' => 'senior',
                'waiver_reason' => 'Claimed discount',
                'method' => 'cash',
            ])
            ->assertStatus(422);

        // Indigent residents are fully waived and no official receipt is issued.
        $indigent = $this->resident(['is_indigent' => true]);
        $third = $this->makeRequest($indigent);

        $this->actingAs($treasurer)
            ->post(route('staff.treasury.payments.store', $third), [
                'amount_paid' => 0,
                'waiver_basis' => 'indigent',
                'waiver_reason' => 'Indigent resident under barangay ordinance',
            ])
            ->assertRedirect();

        $waiver = Payment::where('document_request_id', $third->id)->firstOrFail();
        $this->assertSame('100.00', $waiver->waived_amount);
        $this->assertNull($waiver->receipt);
        $this->assertSame(0.0, Treasury::balance($third->fresh()));
    }

    public function test_waiver_requires_a_reason(): void
    {
        $this->fee(100);
        $this->series();
        $request = $this->makeRequest($this->resident(['is_senior_citizen' => true]));

        $this->actingAs($this->actor('treasurer'))
            ->post(route('staff.treasury.payments.store', $request), [
                'amount_paid' => 80,
                'waiver_basis' => 'senior',
                'method' => 'cash',
            ])
            ->assertStatus(422);

        $this->assertSame(0, Payment::count());
    }

    public function test_voiding_a_receipt_reopens_the_balance_and_keeps_the_number_in_the_daily_summary(): void
    {
        $this->fee(100);
        $series = $this->series('A', 1);
        $request = $this->makeRequest();
        $treasurer = $this->actor('treasurer');

        $this->actingAs($treasurer)->post(route('staff.treasury.payments.store', $request), ['amount_paid' => 100, 'method' => 'cash']);

        $receipt = OfficialReceipt::firstOrFail();

        $this->actingAs($treasurer)
            ->post(route('staff.treasury.payments.void', $receipt->payment), ['reason' => 'Wrong payor name on the receipt'])
            ->assertRedirect();

        $this->assertNotNull($receipt->fresh()->voided_at);
        $this->assertNotNull(Payment::firstOrFail()->voided_at);
        $this->assertSame(100.0, Treasury::balance($request->fresh()));
        $this->assertSame(2, $series->fresh()->next_number, 'The voided number is never reused.');
        $this->assertDatabaseHas('audit_logs', ['action' => 'receipt_voided']);

        $summary = Treasury::dailySummary(today());
        $this->assertSame(0.0, $summary['collected']);
        $this->assertSame(1, $summary['voided_count']);
        $this->assertSame(100.0, $summary['voided_amount']);

        $this->actingAs($treasurer)
            ->get(route('staff.treasury.daily'))
            ->assertOk()
            ->assertSee('A-000001')
            ->assertSee('Voided');

        $this->actingAs($treasurer)
            ->post(route('staff.treasury.payments.void', $receipt->payment), ['reason' => 'Void this receipt again'])
            ->assertStatus(422);

        // A new collection draws the next number, keeping the series auditable.
        $this->actingAs($treasurer)->post(route('staff.treasury.payments.store', $request), ['amount_paid' => 100, 'method' => 'cash']);
        $this->assertSame('A-000002', OfficialReceipt::orderByDesc('id')->firstOrFail()->receipt_number);
    }

    public function test_a_second_waiver_on_the_same_request_is_refused(): void
    {
        $this->fee(100);
        $this->series();
        $treasurer = $this->actor('treasurer');
        $request = $this->makeRequest($this->resident(['is_senior_citizen' => true, 'is_pwd' => true]));

        $this->actingAs($treasurer)
            ->post(route('staff.treasury.payments.store', $request), [
                'amount_paid' => 0,
                'waiver_basis' => 'senior',
                'waiver_reason' => 'RA 9994 senior citizen discount',
            ])
            ->assertRedirect();

        $this->assertSame(80.0, Treasury::balance($request->fresh()));

        // Waivers never stack: the cap is one sector basis per request.
        $this->actingAs($treasurer)
            ->post(route('staff.treasury.payments.store', $request), [
                'amount_paid' => 0,
                'waiver_basis' => 'pwd',
                'waiver_reason' => 'RA 10754 PWD discount',
            ])
            ->assertStatus(422);

        $this->assertSame(1, Payment::count());
    }

    public function test_voiding_a_waiver_only_payment_reopens_the_balance_without_a_receipt(): void
    {
        $this->fee(100);
        $this->series();
        $treasurer = $this->actor('treasurer');
        $request = $this->makeRequest($this->resident(['is_indigent' => true]));

        $this->actingAs($treasurer)
            ->post(route('staff.treasury.payments.store', $request), [
                'amount_paid' => 0,
                'waiver_basis' => 'indigent',
                'waiver_reason' => 'Indigent resident under barangay ordinance',
            ])
            ->assertRedirect();

        $payment = Payment::firstOrFail();
        $this->assertNull($payment->receipt);
        $this->assertSame(0.0, Treasury::balance($request->fresh()));

        $this->actingAs($treasurer)
            ->post(route('staff.treasury.payments.void', $payment), ['reason' => 'Resident is not indigent'])
            ->assertRedirect();

        $this->assertSame(100.0, Treasury::balance($request->fresh()));
        $this->assertDatabaseHas('audit_logs', ['action' => 'payment_voided']);

        $this->actingAs($treasurer)
            ->post(route('staff.treasury.payments.void', $payment), ['reason' => 'Void this waiver again'])
            ->assertStatus(422);
    }

    public function test_creating_an_active_series_retires_the_previous_one_and_numbers_continue_there(): void
    {
        $this->fee(100);
        $first = $this->series('A', 1);
        $treasurer = $this->actor('treasurer');
        $request = $this->makeRequest();

        $this->actingAs($treasurer)
            ->post(route('staff.treasury.payments.store', $request), ['amount_paid' => 50, 'method' => 'cash'])
            ->assertRedirect();

        $this->assertSame('A-000001', OfficialReceipt::firstOrFail()->receipt_number);

        $this->actingAs($treasurer)
            ->post(route('staff.treasury.series.store'), [
                'code' => 'B',
                'name' => 'Booklet B',
                'next_number' => 100,
                'is_active' => 1,
            ])
            ->assertRedirect();

        $this->assertFalse($first->fresh()->is_active);
        $this->assertSame(1, ReceiptSeries::where('is_active', true)->count());

        $this->actingAs($treasurer)
            ->post(route('staff.treasury.payments.store', $request), ['amount_paid' => 50, 'method' => 'cash'])
            ->assertRedirect();

        $this->assertSame('B-000100', OfficialReceipt::orderByDesc('id')->firstOrFail()->receipt_number);
    }

    public function test_daily_summary_totals_collections_by_method(): void
    {
        $this->fee(100);
        $this->series();
        $treasurer = $this->actor('treasurer');

        $first = $this->makeRequest();
        $second = $this->makeRequest();

        $this->actingAs($treasurer)->post(route('staff.treasury.payments.store', $first), ['amount_paid' => 50, 'method' => 'cash']);
        $this->actingAs($treasurer)->post(route('staff.treasury.payments.store', $second), ['amount_paid' => 30, 'method' => 'gcash']);

        $summary = Treasury::dailySummary(today());
        $this->assertSame(80.0, $summary['collected']);
        $this->assertSame(2, $summary['valid_count']);
        $this->assertSame('cash', $summary['by_method']->keys()->first());
        $this->assertSame(30.0, $summary['by_method']['gcash']['paid']);

        $this->actingAs($treasurer)
            ->get(route('staff.treasury.daily', ['date' => today()->toDateString()]))
            ->assertOk()
            ->assertSee('80.00')
            ->assertSee('GCash');

        $this->actingAs($treasurer)
            ->get(route('staff.treasury.daily', ['date' => today()->subDay()->toDateString()]))
            ->assertOk()
            ->assertSee('0.00');
    }
}
