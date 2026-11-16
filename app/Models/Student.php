<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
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
    ];

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function scopeForIndex(Builder $query): Builder
    {
        return $query->select([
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
        ])->latest();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'student_id', 'id');
    }

    /**
     * Get the user's full name.
     */
    protected function fullName(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $value, array $attributes) => trim("{$attributes['student_firstname']} {$attributes['student_middlename']} {$attributes['student_lastname']}"),
        );
    }
}
