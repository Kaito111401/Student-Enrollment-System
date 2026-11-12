<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class CourseController extends Controller
{
    //salaaaaaaaaaa
    /**
     * Display all courses.
     */
    public function index()
    {
        $courses = Course::select([
            'id',
            'course_code',
            'course_name',
            'course_description',
            'units',
        ])->latest()->get(); // transfer to model as scope 

        return Inertia::render('admin-dashboard/course/index', [
            'courses' => $courses,
        ]);
    }

    /**
     * Show the create course form.
     */
    public function create()
    {
        return Inertia::render('admin-dashboard/course/create');
    }

    /**
     * Save a new course.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'course_code' => [
                'required',
                'string',
                'max:255',
                'unique:courses,course_code',
            ],
            'course_name' => [
                'required',
                'string',
                'max:255',
            ],
            'course_description' => [
                'required',
                'string',
            ],
            'units' => [
                'required',
                'integer',
                'min:1',
                'max:99',
            ],
        ]);  //Separate the validation and it must be on form

        $course = Course::create($validated);

        if ($request->expectsJson()) {
            return response()->json($course, 201);
        }

        return redirect()
            ->route('courses.index')
            ->with('success', 'Course created successfully.');
    }

    public function show(Request $request, Course $course)
    {
        return $request->expectsJson()
            ? response()->json($course)
            : redirect()->route('courses.index');
    }

    /**
     * Show the edit course form.
     */
    public function edit(Course $course)
    {
        return Inertia::render('admin-dashboard/course/edit', [
            'course' => $course,
        ]);
    }

    /**
     * Update an existing course.
     */
    public function update(Request $request, Course $course)
    {
        $required = $request->isMethod('patch') ? 'sometimes' : 'required';
        $validated = $request->validate([
            'course_code' => [
                $required,
                'string',
                'max:255',
                Rule::unique('courses', 'course_code')
                    ->ignore($course->id),
            ],
            'course_name' => [
                $required,
                'string',
                'max:255',
            ],
            'course_description' => [
                $required,
                'string',
            ],
            'units' => [
                $required,
                'integer',
                'min:1',
                'max:99',
            ],
        ]);

        $course->update($validated);

        if ($request->expectsJson()) {
            return response()->json($course->fresh());
        }

        return redirect()
            ->route('courses.index')
            ->with('success', 'Course updated successfully.');
    }

    /**
     * Delete a course.
     */
    public function destroy(Request $request, Course $course)
    {
        if ($course->enrollments()->exists()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Cannot delete a course that has enrollments.',
                ], 409);
            }

            return redirect()
                ->route('courses.index')
                ->with(
                    'error',
                    'Cannot delete this course because students are enrolled in it.'
                );
        }

        $course->delete();

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        return redirect()
            ->route('courses.index')
            ->with('success', 'Course deleted successfully.');
    }
}


// do the same for other controllers as well