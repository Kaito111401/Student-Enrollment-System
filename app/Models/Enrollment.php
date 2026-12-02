<?php

namespace App\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enrollment extends Model
{
    protected $attributes = [
        'enrollment_status' => 'Pending',
    ];

    protected $fillable = [
        'student_id',
        'course_id',
        'enrollment_date',
        'enrollment_status',
        'year_level',
        'student_type',
        'semester',
        'document_1_path',
        'document_2_path',
        'document_3_path',
        'picture_2x2_path',
        'review_note',
    ];

    public function scopeCreatedBetween(Builder $query, DateTimeInterface $start, DateTimeInterface $end): Builder
    {
        return $query->whereBetween('created_at', [$start, $end]);
    }

    public function scopeRecentForDashboard(Builder $query): Builder
    {
        return $query->with([
            'student:id,student_firstname,student_middlename,student_lastname',
            'course:id,course_code,course_name,year_level,section,school_year',
        ])->latest()->take(6);
    }

    public function scopeRecentForStudentDashboard(Builder $query): Builder
    {
        return $query->withCourseSummary()->latest()->take(6);
    }

    public function scopeCurrentForStudentDashboard(Builder $query): Builder
    {
        return $query->withCourseDetails()
            ->withStatus('Approved')
            ->latest()
            ->take(4);
    }

    public function scopeWithCourseSummary(Builder $query): Builder
    {
        return $query->with('course:id,course_code,course_name,year_level,section,school_year');
    }

    public function scopeWithCourseDetails(Builder $query): Builder
    {
        return $query->with('course:id,course_code,course_name,units,year_level,section,school_year');
    }

    public function scopeWithStatus(Builder $query, string $status): Builder
    {
        return $query->where('enrollment_status', $status);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('enrollment_status', ['Pending', 'Approved']);
    }

    public function scopeForCourse(Builder $query, int $courseId): Builder
    {
        return $query->where('course_id', $courseId);
    }

    public function scopeForStudent(Builder $query, int $studentId): Builder
    {
        return $query->where('student_id', $studentId);
    }

    public function scopeForStudentUser(Builder $query, int $userId): Builder
    {
        return $query->whereHas('student', fn (Builder $studentQuery) => $studentQuery->forUser($userId));
    }

    public function scopeWithStudentAndCourse(Builder $query): Builder
    {
        return $query->with(['student', 'course']);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id', 'id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id', 'id');
    }
}
