<?php

namespace App\Services\Student;

use App\Models\Course;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class CourseService
{
    public function getStudentFormCourses(): Collection
    {
        return Course::forStudentForm()->get();
    }

    public function paginateStudentPortalCourses(): LengthAwarePaginator
    {
        return Course::forStudentPortal()->paginate(12);
    }

    public function getAvailableCourses(): Collection
    {
        return Course::with('enrollments.student')->latest()->get();
    }

    public function getCoursesForStudent(int $studentId): Collection
    {
        return Course::query()
            ->whereHas('enrollments', fn ($query) => $query->where('student_id', $studentId))
            ->with('enrollments')
            ->latest()
            ->get();
    }

    public function getStudentCourses(int $studentId): Collection
    {
        return $this->getCoursesForStudent($studentId);
    }
}
