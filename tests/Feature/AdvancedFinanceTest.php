<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Charge;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdvancedFinanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_financial_aid_is_applied_and_explained_on_new_charges(): void
    {
        [$admin, $year, , $student, $enrollment] = $this->data();
        $this->asUser($admin);
        $aid = $this->postJson('/api/v1/financial-aids', [
            'student_id' => $student->id, 'academic_year_id' => $year->id, 'type' => 'scholarship', 'percentage' => 25,
            'starts_on' => '2026-03-01', 'ends_on' => '2026-12-20', 'reason' => 'Mérito académico',
        ])->assertCreated()->json('data.id');
        $this->postJson('/api/v1/charges', ['enrollment_id' => $enrollment->id, 'concept' => 'Pensión', 'amount' => '100.00', 'due_on' => '2026-04-10', 'installments' => 1])->assertOk();

        $this->assertDatabaseHas('charges', ['enrollment_id' => $enrollment->id, 'base_amount_cents' => 10000, 'amount_cents' => 7500, 'financial_aid_id' => $aid]);
        $charge = Charge::firstOrFail();
        $this->assertDatabaseHas('charge_adjustments', ['charge_id' => $charge->id, 'type' => 'discount', 'amount_cents' => -2500]);
        $this->getJson("/api/v1/billing/{$enrollment->id}/finance")->assertOk()->assertJsonPath('data.summary.discount_cents', 2500);
    }

    public function test_payment_agreement_creates_atomic_schedule_and_late_fee_only_once(): void
    {
        [$admin, , , , $enrollment] = $this->data();
        $this->asUser($admin);
        $this->postJson('/api/v1/payment-agreements', [
            'enrollment_id' => $enrollment->id, 'title' => 'Convenio matrícula', 'signed_on' => '2026-03-01', 'notes' => 'Acuerdo familiar',
            'installments' => [['due_on' => '2026-04-01', 'amount' => '50.00'], ['due_on' => '2026-05-01', 'amount' => '50.00']],
        ])->assertCreated();
        $this->assertDatabaseCount('payment_agreements', 1);
        $this->assertDatabaseCount('charges', 2);

        $payload = ['enrollment_id' => $enrollment->id, 'as_of' => '2026-05-20', 'percentage' => 10, 'grace_days' => 5, 'max_amount' => '8.00'];
        $this->postJson('/api/v1/late-fees/apply', $payload)->assertOk()->assertJsonPath('data.affected', 2);
        $this->postJson('/api/v1/late-fees/apply', $payload)->assertOk()->assertJsonPath('data.affected', 0);
        $this->assertDatabaseCount('charge_adjustments', 2);
        $this->assertSame(11000, Charge::sum('amount_cents'));
    }

    public function test_overlapping_aid_and_invalid_agreement_roll_back(): void
    {
        [$admin, $year, , $student, $enrollment] = $this->data();
        $this->asUser($admin);
        $aid = ['student_id' => $student->id, 'academic_year_id' => $year->id, 'type' => 'discount', 'amount' => '15.00', 'starts_on' => '2026-03-01', 'ends_on' => '2026-06-30', 'reason' => 'Convenio institucional'];
        $this->postJson('/api/v1/financial-aids', $aid)->assertCreated();
        $this->postJson('/api/v1/financial-aids', $aid)->assertJsonValidationErrors('starts_on');
        $agreement = ['enrollment_id' => $enrollment->id, 'title' => 'Plan especial', 'signed_on' => '2026-03-01', 'installments' => [['due_on' => '2026-04-01', 'amount' => '20.00'], ['due_on' => '2026-04-01', 'amount' => '20.00']]];
        $this->postJson('/api/v1/payment-agreements', $agreement)->assertJsonValidationErrors('installments');
        $this->assertDatabaseCount('payment_agreements', 0);
        $this->assertDatabaseCount('charges', 0);
    }

    private function data(): array
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $year = AcademicYear::create(['name' => '2026', 'starts_on' => '2026-03-01', 'ends_on' => '2026-12-20', 'is_open' => true]);
        $room = Classroom::create(['academic_year_id' => $year->id, 'level' => 'Primaria', 'grade' => 2, 'section' => 'A', 'capacity' => 30]);
        $student = Student::create(['document' => 'FIN-123456', 'first_name' => 'Luis', 'last_name' => 'Pérez', 'birth_date' => '2016-01-01', 'guardian_name' => 'Marta', 'guardian_phone' => '999123456', 'active' => true]);
        $enrollment = Enrollment::create(['student_id' => $student->id, 'academic_year_id' => $year->id, 'classroom_id' => $room->id, 'user_id' => $admin->id, 'enrolled_on' => '2026-03-01', 'status' => 'active']);

        return [$admin, $year, $room, $student, $enrollment];
    }
}
