<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Feedback extends Model
{
    protected $table = 'student_feedbacks';

    protected $fillable = [
        'user_id',
        'full_name',
        'email',
        'rating',
        'comments',
    ];
}
