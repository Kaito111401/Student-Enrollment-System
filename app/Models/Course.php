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

    public function scopeForStudentForm(Builder $query): Builder
    {
        return $query->select([
            'id',
            'course_code',
            'course_name',
        ])->orderBy('course_name');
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

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'course_id', 'id');
    }
}
