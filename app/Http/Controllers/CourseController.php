<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class CourseController extends Controller
{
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
        ])->latest()->get();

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
            ],
        ]);

        Course::create($validated);

        return redirect()
            ->route('courses.index')
            ->with('success', 'Course created successfully.');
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
        $validated = $request->validate([
            'course_code' => [
                'required',
                'string',
                'max:255',
                Rule::unique('courses', 'course_code')
                    ->ignore($course->id),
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
            ],
        ]);

        $course->update($validated);

        return redirect()
            ->route('courses.index')
            ->with('success', 'Course updated successfully.');
    }

    /**
     * Delete a course.
     */
    public function destroy(Course $course)
    {
        if ($course->enrollments()->exists()) {
            return redirect()
                ->route('courses.index')
                ->with(
                    'error',
                    'Cannot delete this course because students are enrolled in it.'
                );
        }

        $course->delete();

        return redirect()
            ->route('courses.index')
            ->with('success', 'Course deleted successfully.');
    }
}
