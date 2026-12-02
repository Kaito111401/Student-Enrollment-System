<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    use HasFactory;

    protected $hidden = ['semester'];

    protected $fillable = [
        'course_code',
        'course_name',
        'course_description',
        'units',
        'year_level',
        'section',
        'school_year',
    ];

    public function scopeForIndex(Builder $query): Builder
    {
        return $query->select([
            'id',
            'course_code',
            'course_name',
            'course_description',
            'units',
            'year_level',
            'section',
            'school_year',
        ])->orderByRaw("CASE year_level WHEN '1st Year' THEN 1 WHEN '2nd Year' THEN 2 WHEN '3rd Year' THEN 3 WHEN '4th Year' THEN 4 ELSE 5 END")
            ->orderBy('course_name')
            ->orderBy('course_code')
            ->orderBy('school_year')
            ->orderBy('section');
    }

    public function scopeForStudentPortal(Builder $query): Builder
    {
        return $query->select([
            'id',
            'course_code',
            'course_name',
            'course_description',
            'units',
            'year_level',
            'section',
            'school_year',
        ])->whereNotNull('year_level')
            ->whereNotNull('section')
            ->whereNotNull('school_year')
            ->orderByRaw("CASE year_level WHEN '1st Year' THEN 1 WHEN '2nd Year' THEN 2 WHEN '3rd Year' THEN 3 WHEN '4th Year' THEN 4 ELSE 5 END")
            ->orderBy('course_name')
            ->orderBy('course_code')
            ->orderBy('school_year')
            ->orderBy('section');
    }

    public function scopeWithEnrollmentStudents(Builder $query): Builder
    {
        return $query->with('enrollments.student');
    }

    public function scopeWithEnrollmentsForStudent(Builder $query, int $studentId): Builder
    {
        return $query->whereHas(
            'enrollments',
            fn (Builder $enrollments) => $enrollments->forStudent($studentId),
        )->with('enrollments');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'course_id', 'id');
    }
}
