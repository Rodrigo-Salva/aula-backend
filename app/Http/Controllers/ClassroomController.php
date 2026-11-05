<?php

namespace App\Http\Controllers;

use App\Actions\Classroom\CreateClassroomAction;
use App\Actions\Classroom\UpdateClassroomAction;
use App\DTOs\Classroom\ClassroomDto;
use App\Http\Requests\Classroom\ClassroomRequest;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;

class ClassroomController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return self::authorizeResource(Classroom::class, 'classroom');
    }

    public function index(Request $request)
    {
        $classrooms = Classroom::with(['academicYear', 'courses'])->withCount(['enrollments as occupied' => fn ($q) => $q->where('status', 'active')])->when($request->filled('year'), fn ($q) => $q->where('academic_year_id', $request->query('year')))->orderByDesc('academic_year_id')->orderBy('level')->orderBy('grade')->orderBy('section')->paginate(12)->withQueryString();

        return view('classrooms.index', ['classrooms' => $classrooms, 'years' => AcademicYear::orderByDesc('name')->get()]);
    }

    public function create()
    {
        return $this->form(new Classroom);
    }

    public function edit(Classroom $classroom)
    {
        return $this->form($classroom->load('courses'));
    }

    public function store(ClassroomRequest $request, CreateClassroomAction $action)
    {
        $action->execute(ClassroomDto::fromRequest($request));

        return redirect()->route('classrooms.index')->with('success', 'Sección creada.');
    }

    public function update(ClassroomRequest $request, Classroom $classroom, UpdateClassroomAction $action)
    {
        $action->execute($classroom, ClassroomDto::fromRequest($request));

        return redirect()->route('classrooms.index')->with('success', 'Sección actualizada.');
    }

    private function form(Classroom $classroom)
    {
        return view('classrooms.form', ['classroom' => $classroom, 'years' => AcademicYear::orderByDesc('name')->get(), 'courses' => Course::orderBy('name')->get()]);
    }
}
