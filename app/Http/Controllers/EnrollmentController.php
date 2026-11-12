<?php

namespace App\Http\Controllers;

use App\Http\Requests\EnrollmentRequest;
use App\Models\Enrollment;
use Illuminate\Http\Request;
use Inertia\Inertia;

class EnrollmentController extends Controller
{
    public function index()
    {
        $enrollments = Enrollment::with(['student', 'course'])->latest()->paginate(10);

        return request()->expectsJson()
            ? response()->json($enrollments)
            : Inertia::render('admin-dashboard/enrollment/index', [
                'enrollments' => $enrollments,
            ]);
    }

    public function create()
    {
        return redirect()->route('enrollments.index');
    }

    public function store(EnrollmentRequest $request)
    {
        $enrollment = Enrollment::create($request->validated());

        if ($request->expectsJson()) {
            return response()->json($enrollment->load(['student', 'course']), 201);
        }

        return redirect()
            ->route('enrollments.index')
            ->with('success', 'Enrollment created successfully.');
    }

    public function show(Request $request, Enrollment $enrollment)
    {
        return $request->expectsJson()
            ? response()->json($enrollment->load(['student', 'course']))
            : redirect()->route('enrollments.index');
    }

    public function edit(Enrollment $enrollment)
    {
        return redirect()->route('enrollments.index');
    }

    public function update(EnrollmentRequest $request, Enrollment $enrollment)
    {
        $enrollment->update($request->validated());

        if ($request->expectsJson()) {
            return response()->json($enrollment->fresh(['student', 'course']));
        }

        return redirect()
            ->route('enrollments.index')
            ->with('success', 'Enrollment updated successfully.');
    }

    public function destroy(Request $request, Enrollment $enrollment)
    {
        $enrollment->delete();

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        return redirect()
            ->route('enrollments.index')
            ->with('success', 'Enrollment deleted successfully.');
    }
}
