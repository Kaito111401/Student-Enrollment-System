<?php

namespace App\Services;

use App\Models\Course;

class CourseService
{
    public function getAllCourses()
    {
        return Course::select([
            'id',
            'course_code',
            'course_name',
            'course_description',
            'units',
        ])->latest()->get();
    }
}
