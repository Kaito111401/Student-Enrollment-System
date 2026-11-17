<?php

namespace App\Services\Student;

use App\Models\Course;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class CourseService
{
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
        return Course::withEnrollmentsForStudent($studentId)
            ->latest()
            ->get();
    }

    public function getStudentCourses(int $studentId): Collection
    {
        return $this->getCoursesForStudent($studentId);
    }
}
