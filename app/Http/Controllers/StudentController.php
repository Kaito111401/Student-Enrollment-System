<?php

namespace App\Http\Controllers;

use App\Http\Requests\StudentRequest;
use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class StudentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $students = Student::select([
            'id',
            'user_id',
            'student_firstname',
            'student_lastname',
            'student_middlename',
            'student_email',
            'student_phone',
            'student_address',
            'student_gender',
            'student_birthdate',
            'student_nationality',
            'student_religion',
            'student_guardian_name',
            'student_guardian_phone',
            'student_guardian_address',
            'student_program',
            'student_year',
        ])->latest()->get();

        return Inertia::render('admin-dashboard/student/index', [
            'students' => $students,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return Inertia::render('admin-dashboard/student/create', [
            'users' => User::query()
                ->whereDoesntHave('student')
                ->orderBy('name')
                ->get(['id', 'name', 'email']),
            'courses' => Course::query()
                ->orderBy('course_name')
                ->get(['id', 'course_code']),
        ]);
    }

    public function store(StudentRequest $request)
    {
        $student = Student::create($request->validated());

        if ($request->expectsJson()) {
            return response()->json($student, 201);
        }

        return redirect()
            ->route('students.index')
            ->with('success', 'Student created successfully.');
    }

    public function show(Request $request, Student $student)
    {
        return $request->expectsJson()
            ? response()->json($student)
            : redirect()->route('students.index');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Student $student)
    {
        return Inertia::render('admin-dashboard/student/edit', [
            'student' => $student,
            'courses' => Course::query()
                ->orderBy('course_name')
                ->get(['id', 'course_code']),
        ]);
    }

    public function update(StudentRequest $request, Student $student)
    {
        $student->update($request->validated());

        if ($request->expectsJson()) {
            return response()->json($student->fresh());
        }

        return redirect()
            ->route('students.index')
            ->with('success', 'Student information updated successfully.');
    }

    public function destroy(Request $request, Student $student)
    {
        $student->delete();

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        return redirect()
            ->route('students.index')
            ->with('success', 'Student deleted successfully.');
    }
}
