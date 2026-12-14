<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Admin sees every course, a normal user sees only their own.
        $courses = $user->role === 'admin'
            ? Course::with('user')->latest()->get()
            : $user->courses()->latest()->get();

        return view('course.list', ['courses' => $courses]);
    }

    // GET /courses/search?search=laravel  (called by fetch() on the course list page)
    public function search(Request $request)
    {
        // Extract the search parameter.
        $search = trim((string) $request->query('search', ''));

        $user = $request->user();

        // Build the course query. The same rule as index():
        // admin searches every course, a normal user only searches their own.
        $query = $user->role === 'admin'
            ? Course::with('user:id,name')
            : $user->courses();

        // Courses whose name contains the search term. An empty search returns all of them.
        if ($search !== '') {
            $query->where('name', 'like', '%'.$search.'%');
        }

        // Return the matching courses as JSON.
        return response()->json($query->latest()->get());
    }

    public function create()
    {
        return view('course.create');
    }

    public function store(Request $request)
    {
        // The owner is always the logged in user, never a value from the browser.
        $course = $request->user()->courses()->create($request->validate($this->rules()));

        return redirect()
            ->route('courses.index')
            ->with('success', "Course {$course->name} created successfully!");
    }

    public function show(Course $course)
    {
        Gate::authorize('manage-course', $course);

        return view('course.detail', ['course' => $course]);
    }

    public function edit(Course $course)
    {
        Gate::authorize('manage-course', $course);

        return view('course.edit', ['course' => $course]);
    }

    public function update(Request $request, Course $course)
    {
        Gate::authorize('manage-course', $course);

        $course->update($request->validate($this->rules()));

        return redirect()
            ->route('courses.show', $course)
            ->with('success', 'Course updated successfully!');
    }

    public function destroy(Course $course)
    {
        Gate::authorize('manage-course', $course);

        $course->delete();

        return redirect()
            ->route('courses.index')
            ->with('success', 'Course deleted successfully!');
    }

    private function rules(): array
    {
        return [
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'duration'    => 'required|integer|min:1',
            'fee'         => 'required|numeric|min:0',
            'difficulty'  => ['required', Rule::in(['Easy', 'Medium', 'Hard'])],
            'is_active'   => 'boolean',
        ];
    }
}
