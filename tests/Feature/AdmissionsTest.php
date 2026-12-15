<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\School;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdmissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_admission_flow_converts_applicant_into_enrolled_student(): void
    {
        [$admin, $year, $classroom] = $this->setupSchool();
        $this->asUser($admin);
        $application = $this->postJson('/api/v1/admissions', $this->payload($year->id))->assertCreated();
        $id = $application->json('data.id');

        $this->patchJson("/api/v1/admissions/$id/status", ['status' => 'submitted'])->assertOk();
        $this->patchJson("/api/v1/admissions/$id/status", ['status' => 'under_review'])->assertOk();
        $this->postJson("/api/v1/admissions/$id/evaluations", ['criterion' => 'Entrevista', 'score' => 18, 'max_score' => 20, 'note' => 'Aprobado'])->assertCreated();
        $this->patchJson("/api/v1/admissions/$id/status", ['status' => 'accepted'])->assertOk();
        $this->postJson("/api/v1/admissions/$id/enroll", ['classroom_id' => $classroom->id, 'enrolled_on' => '2026-03-02'])->assertOk();

        $this->assertDatabaseHas('students', ['document' => 'POST-123456']);
        $this->assertDatabaseHas('enrollments', ['classroom_id' => $classroom->id, 'status' => 'active']);
        $this->assertDatabaseHas('admission_applications', ['id' => $id, 'status' => 'enrolled']);
        $this->postJson("/api/v1/admissions/$id/enroll", ['classroom_id' => $classroom->id])->assertJsonValidationErrors('status');
    }

    public function test_admission_status_transitions_and_documents_are_validated(): void
    {
        Storage::fake('local');
        [$admin, $year] = $this->setupSchool();
        $this->asUser($admin);
        $id = $this->postJson('/api/v1/admissions', $this->payload($year->id))->assertCreated()->json('data.id');
        $this->patchJson("/api/v1/admissions/$id/status", ['status' => 'accepted'])->assertJsonValidationErrors('status');
        $document = $this->post("/api/v1/admissions/$id/documents", ['kind' => 'dni', 'file' => UploadedFile::fake()->image('dni.jpg')], ['Accept' => 'application/json'])->assertCreated();
        $documentId = $document->json('data.id');
        $this->patchJson("/api/v1/admission-documents/$documentId", ['status' => 'rejected'])->assertJsonValidationErrors('review_note');
        $this->patchJson("/api/v1/admission-documents/$documentId", ['status' => 'approved'])->assertOk();
        $this->get("/api/v1/admission-documents/$documentId/download")->assertOk();
    }

    public function test_admission_catalog_is_available_to_secretary(): void
    {
        [, $year, $classroom] = $this->setupSchool();
        app(TenantContext::class)->set(School::findOrFail(1));
        $secretary = User::factory()->create(['role' => 'secretaria']);
        app(TenantContext::class)->clear();
        $this->asUser($secretary);

        $this->getJson('/api/v1/admissions/catalog/years')->assertOk()->assertJsonPath('data.0.id', $year->id);
        $this->getJson('/api/v1/admissions/catalog/classrooms?academic_year_id='.$year->id)->assertOk()->assertJsonPath('data.0.id', $classroom->id);
    }

    private function setupSchool(): array
    {
        app(TenantContext::class)->set(School::findOrFail(1));
        $admin = User::factory()->create(['role' => 'admin']);
        $year = AcademicYear::create(['name' => '2026', 'starts_on' => '2026-03-01', 'ends_on' => '2026-12-20', 'is_open' => true]);
        $classroom = Classroom::create(['academic_year_id' => $year->id, 'level' => 'Primaria', 'grade' => 1, 'section' => 'A', 'capacity' => 30]);
        app(TenantContext::class)->clear();

        return [$admin, $year, $classroom];
    }

    private function payload(int $yearId): array
    {
        return ['document' => 'POST-123456', 'first_name' => 'Lucía', 'last_name' => 'Rojas', 'birth_date' => '2018-04-12', 'guardian_name' => 'Rosa Rojas', 'guardian_phone' => '999123456', 'guardian_email' => 'rosa@example.com', 'academic_year_id' => $yearId, 'level' => 'Primaria', 'grade' => 1, 'status' => 'draft'];
    }
}
