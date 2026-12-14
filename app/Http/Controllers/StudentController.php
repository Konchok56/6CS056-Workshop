<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    // Students shown per page on the student list.
    private const PER_PAGE = 10;

    // GET /students: only returns the page. The rows are loaded by fetch() from data().
    public function index()
    {
        return view('student.list');
    }

    // GET /students/data?search=john&page=2  (called by fetch() on the student list page)
    public function data(Request $request)
    {
        // Get the search term from the request.
        $search = trim((string) $request->query('search', ''));

        // Get the requested page (never below 1).
        $page = max(1, (int) $request->query('page', 1));

        // Create a Student query.
        $query = Student::query();

        // Apply the search condition if a search term exists.
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('phone', 'like', '%'.$search.'%');
            });
        }

        // Last page from the total number of matching students and the page size.
        // e.g. 47 students / 10 per page = 5 pages. An empty result still has page 1.
        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $lastPage);

        // Apply pagination using skip() and take().
        $students = $query->orderBy('id')
            ->skip(($page - 1) * self::PER_PAGE)
            ->take(self::PER_PAGE)
            ->get(['id', 'name', 'email', 'phone']);

        // Return the students and pagination information as JSON.
        return response()->json([
            'students'     => $students,
            'current_page' => $page,
            'last_page'    => $lastPage,
            'total'        => $total,
        ]);
    }

    public function create()
    {
        return view('student.create');
    }

    public function store(Request $request)
    {
        $student = Student::create($request->validate($this->rules()));

        return redirect()
            ->route('students.index')
            ->with('success', "Student {$student->name} created successfully!");
    }

    public function show(Student $student)
    {
        return view('student.detail', ['student' => $student]);
    }

    public function edit(Student $student)
    {
        return view('student.edit', ['student' => $student]);
    }

    public function update(Request $request, Student $student)
    {
        $student->update($request->validate($this->rules($student)));

        return redirect()
            ->route('students.show', $student)
            ->with('success', 'Student updated successfully!');
    }

    public function destroy(Student $student)
    {
        $student->delete();

        return redirect()
            ->route('students.index')
            ->with('success', 'Student deleted successfully!');
    }

    private function rules(?Student $student = null): array
    {
        return [
            'name'          => 'required|string|max:255',
            'email'         => [
                'required', 'email', 'max:255',
                Rule::unique('students')->ignore($student?->id),
            ],
            'phone'         => 'required|string|max:20',
            'address'       => 'nullable|string|max:500',
            'date_of_birth' => 'nullable|date',
        ];
    }
}
