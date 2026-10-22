<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class StudentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $students = Student::select([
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
        return Inertia::render('admin-dashboard/course/create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(Student $student)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Student $student)
    {
        return Inertia::render('admin-dashboard/course/edit', [
            'student' => $student,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Student $student)
    {
        $validated = $request->validate([
            'student_firstname' => [
                'required',
                'string',
                'max:255',
            ],
            'student_middlename' => [
                'nullable',
                'string',
                'max:255',
            ],
            'student_lastname' => [
                'required',
                'string',
                'max:255',
            ],
            'student_email' => [
                'required',
                'string',
                'max:255',
                Rule::unique('students', 'student_email')
                    ->ignore($student->id),
            ],
            'student_phone' => [
                'nullable',
                'string',
                'max:255',
            ],
            'student_address' => [
                'required',
                'string',
                'max:255',
            ],
            'student_gender' => [
                'required',
                'string',
                'max:255',
            ],
            'student_birthdate' => [
                'required',
                'date',
            ],
            'student_nationality' => [
                'required',
                'string',
                'max:255',
            ],
            'student_religion' => [
                'nullable',
                'string',
                'max:255',
            ],
            'student_guardian_name' => [
                'required',
                'string',
                'max:255',
            ],
            'student_guardian_phone' => [
                'nullable',
                'string',
                'max:255',
            ],
            'student_guardian_address' => [
                'required',
                'string',
                'max:255',
            ],
            'student_program' => [
                'nullable',
                'string',
                'max:255',
            ],
            'student_year' => [
                'nullable',
                'string',
                'max:255',
            ],


        ]);

        $student->update($validated);

        return redirect()
            ->route('students.index')
            ->with('success', 'Student Information has been updated successfully.');
    }

    /**
     * Delete Student User
     */
    public function destroy(Student $student)
    {
        
    }
}
