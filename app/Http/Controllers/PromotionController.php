<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Services\PromotionService;
use Illuminate\Http\Request;

class PromotionController extends Controller
{
    public function __construct(private PromotionService $promotions) {}

    public function index(Request $request)
    {
        $data = $request->validate(['source_id' => ['nullable', 'integer', 'exists:classrooms,id'], 'target_id' => ['nullable', 'integer', 'exists:classrooms,id']]);
        $classrooms = Classroom::with('academicYear')->withCount(['enrollments as occupied' => fn ($query) => $query->where('status', 'active')])
            ->orderByDesc('academic_year_id')->orderBy('level')->orderBy('grade')->orderBy('section')->get();
        $source = isset($data['source_id']) ? $classrooms->firstWhere('id', (int) $data['source_id']) : null;
        $target = isset($data['target_id']) ? $classrooms->firstWhere('id', (int) $data['target_id']) : null;
        $students = $source ? $source->enrollments()->where('status', 'active')->with('student')->get()->sortBy('student.last_name') : collect();
        $compatible = $source ? $classrooms->filter(fn (Classroom $room) => $this->promotions->isNext($source, $room)) : collect();
        $available = $target ? max(0, $target->capacity - $target->occupied) : 0;

        return view('promotions.index', compact('classrooms', 'source', 'target', 'students', 'compatible', 'available'));
    }

    public function store(Request $request)
    {
        $data = $request->validate(['source_id' => ['required', 'integer', 'exists:classrooms,id'], 'target_id' => ['required', 'integer', 'exists:classrooms,id'], 'enrolled_on' => ['required', 'date_format:Y-m-d']]);
        $count = $this->promotions->renew((int) $data['source_id'], (int) $data['target_id'], $data['enrolled_on'], $request->user()->id);

        return redirect()->route('promotions.index')->with('success', $count.' matrículas renovadas correctamente.');
    }
}
