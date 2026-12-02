<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CourseRequest;
use App\Models\Course;
use App\Services\Admin\CourseService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CourseController extends Controller
{
    /**
     * Display all courses.
     */
    public function index(CourseService $courseService)
    {
        $courses = $courseService->getPaginatedCourses();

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
    public function store(CourseRequest $request, CourseService $courseService)
    {
        $course = $courseService->createCourse($request->validated());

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
    public function update(CourseRequest $request, Course $course, CourseService $courseService)
    {
        $course = $courseService->updateCourse(
            (int) $course->getKey(),
            $request->validated(),
        );

        abort_if($course === null, 404);

        if ($request->expectsJson()) {
            return response()->json($course);
        }

        return redirect()
            ->route('courses.index')
            ->with('success', 'Course updated successfully.');
    }

    /**
     * Delete a course.
     */
    public function destroy(Request $request, Course $course, CourseService $courseService)
    {
        if (! $courseService->deleteCourse($course->id)) {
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

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        return redirect()
            ->route('courses.index')
            ->with('success', 'Course deleted successfully.');
    }
}

// do the same for other controllers as well
