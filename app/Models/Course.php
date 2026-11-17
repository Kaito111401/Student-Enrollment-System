<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    use HasFactory;

    protected $fillable = [
        'course_code',
        'course_name',
        'course_description',
        'units',
    ];

    public function scopeForIndex(Builder $query): Builder
    {
        return $query->select([
            'id',
            'course_code',
            'course_name',
            'course_description',
            'units',
        ])->latest();
    }

    public function scopeForStudentPortal(Builder $query): Builder
    {
        return $query->select([
            'id',
            'course_code',
            'course_name',
            'course_description',
            'units',
        ])->orderBy('course_name');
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
