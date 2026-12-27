<?php

namespace App\Http\Controllers\API\v1\Document;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\SchoolSetting;
use App\Services\GradeSheet;
use App\Services\SimplePdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AcademicPdfController extends Controller
{
    public function __construct(private SimplePdf $pdf) {}

    public function receipt(Payment $payment)
    {
        $payment->load(['charge.enrollment.student', 'charge.enrollment.academicYear', 'user']);
        Gate::authorize('view', $payment->charge->enrollment->student);
        $enrollment = $payment->charge->enrollment;

        $voided = $payment->voided_at
            ? ['*** PAGO ANULADO el '.$payment->voided_at->format('d/m/Y').' - SIN VALIDEZ ***', 'Motivo: '.($payment->void_reason ?: '—'), '']
            : [];

        return $this->download('recibo-'.$payment->code.'.pdf', 'RECIBO DE PAGO '.$payment->code.($payment->voided_at ? ' (ANULADO)' : ''), [
            ...$voided,
            $this->school(), 'Estudiante: '.$enrollment->student->full_name, 'Documento: '.$enrollment->student->document,
            'Año académico: '.$enrollment->academicYear->name, 'Concepto: '.$payment->charge->concept,
            'Importe: S/ '.number_format($payment->amount_cents / 100, 2), 'Fecha: '.$payment->paid_on->format('d/m/Y'),
            'Medio: '.$payment->method, 'Referencia: '.($payment->reference ?: '—'), 'Registrado por: '.$payment->user->name,
        ]);
    }

    public function statement(Enrollment $enrollment)
    {
        $this->authorizeEnrollment($enrollment);
        $enrollment->load(['student', 'academicYear', 'classroom', 'charges.payments']);
        $lines = [$this->school(), 'Estudiante: '.$enrollment->student->full_name, 'Matrícula: '.$enrollment->code, 'Año / sección: '.$enrollment->academicYear->name.' / '.$enrollment->classroom->label, ''];
        foreach ($enrollment->charges->sortBy('due_on') as $charge) {
            $lines[] = implode(' | ', [$charge->due_on->format('d/m/Y'), $charge->concept, 'Total S/ '.number_format($charge->amount_cents / 100, 2), 'Pagado S/ '.number_format($charge->paid_cents / 100, 2), 'Saldo S/ '.number_format($charge->balance_cents / 100, 2), $charge->status_label]);
        }
        $lines[] = '';
        $lines[] = 'SALDO TOTAL: S/ '.number_format($enrollment->charges->sum('balance_cents') / 100, 2);

        return $this->download('estado-cuenta-'.$enrollment->code.'.pdf', 'ESTADO DE CUENTA', $lines);
    }

    public function certificate(Enrollment $enrollment)
    {
        $this->authorizeEnrollment($enrollment);
        abort_unless($enrollment->status === 'active', 422, 'No se puede emitir la constancia de una matrícula anulada.');
        $enrollment->load(['student', 'academicYear', 'classroom']);

        return $this->download('constancia-'.$enrollment->code.'.pdf', 'CONSTANCIA DE MATRÍCULA', [
            $this->school(), '', 'Se deja constancia que '.$enrollment->student->full_name.', identificado(a) con documento '.$enrollment->student->document.', se encuentra matriculado(a) en '.$enrollment->classroom->label.' para el año académico '.$enrollment->academicYear->name.'.',
            '', 'Código de matrícula: '.$enrollment->code, 'Fecha de matrícula: '.$enrollment->enrolled_on?->format('d/m/Y'), 'Estado: Activa', '', 'Emitido el '.now()->format('d/m/Y H:i').'.',
        ]);
    }

    public function reportCard(Request $request, Enrollment $enrollment, GradeSheet $grades)
    {
        $this->authorizeEnrollment($enrollment);
        $enrollment->load(['student', 'academicYear.terms', 'classroom.courses', 'grades.course', 'competencyScores.competency.course', 'attendances']);
        $terms = $grades->visibleTerms($enrollment, $request->user());
        $lines = [$this->school(), 'Estudiante: '.$enrollment->student->full_name, 'Año / sección: '.$enrollment->academicYear->name.' / '.$enrollment->classroom->label, ''];
        foreach ($terms as $term) {
            $lines[] = strtoupper($term->name).' - '.$term->status;
            foreach ($enrollment->grades->where('term', $term->number) as $grade) {
                $lines[] = '  '.$grade->course->name.': '.$grade->mark.($grade->comment ? ' - '.$grade->comment : '');
                foreach ($enrollment->competencyScores->where('term', $term->number)->where('competency.course_id', $grade->course_id) as $score) {
                    $lines[] = '    '.$score->competency->code.' '.$score->competency->name.': '.$score->mark.($score->feedback ? ' - '.$score->feedback : '');
                }
            }
            $lines[] = '';
        }

        return $this->download('libreta-'.$enrollment->code.'.pdf', 'LIBRETA DE CALIFICACIONES', $lines);
    }

    private function authorizeEnrollment(Enrollment $enrollment): void
    {
        $enrollment->loadMissing('student');
        Gate::authorize('view', $enrollment->student);
    }

    private function school(): string
    {
        $settings = SchoolSetting::query()->first();

        return ($settings?->name ?? 'Institución educativa').($settings?->address ? ' - '.$settings->address : '');
    }

    private function download(string $filename, string $title, array $lines)
    {
        return response($this->pdf->render($title, $lines), 200, [
            'Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store',
        ]);
    }
}
