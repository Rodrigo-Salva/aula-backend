<?php

namespace App\Http\Controllers;

use App\Services\StudentImportService;
use App\Support\Csv;
use Illuminate\Http\Request;

class StudentImportController extends Controller
{
    public function __construct(private StudentImportService $imports) {}

    public function create()
    {
        return view('students.import');
    }

    public function template()
    {
        return response()->streamDownload(function () {
            $out = Csv::open();
            $this->imports->writeTemplate($out);
            fclose($out);
        }, 'plantilla-alumnos.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function store(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'max:2048', 'mimes:csv,txt']]);
        $count = $this->imports->import($request->file('file')->getRealPath());

        return redirect()->route('students.index')->with('success', $count.' alumnos importados correctamente.');
    }
}
