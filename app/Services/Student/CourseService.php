<?php

namespace App\Services\Student;

use App\Models\Course;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class CourseService
{
    public function paginateStudentPortalCourses(array $filters): LengthAwarePaginator
    {
        $query = Course::forStudentPortal();
        $search = trim($filters['search'] ?? '');

        if ($search !== '') {
            $pattern = '%'.strtolower($search).'%';
            $query->where(function ($query) use ($pattern): void {
                $query->whereRaw('LOWER(course_code) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(course_name) LIKE ?', [$pattern]);
            });
        }

        if (($filters['school_year'] ?? '') !== '') {
            $query->where('school_year', $filters['school_year']);
        }

        if (($filters['year_level'] ?? '') !== '') {
            $query->where('year_level', $filters['year_level']);
        }

        return $query->paginate(12)->withQueryString();
    }

    /**
     * @return list<string>
     */
    public function getAvailableSchoolYears(): array
    {
        return Course::query()
            ->whereNotNull('year_level')
            ->whereNotNull('school_year')
            ->distinct()
            ->orderByDesc('school_year')
            ->pluck('school_year')
            ->all();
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
