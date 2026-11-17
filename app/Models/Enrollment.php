<?php

namespace App\Models;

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
        'review_note',
    ];

    public function scopeWithStatus(Builder $query, string $status): Builder
    {
        return $query->where('enrollment_status', $status);
    }

    public function scopeForCourse(Builder $query, int $courseId): Builder
    {
        return $query->where('course_id', $courseId);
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
